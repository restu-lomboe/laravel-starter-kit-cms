<?php

use App\Models\Company;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component {
    public Company $company;
    public string $name = '';
    public string $slug = '';
    public string $email = '';
    public string $phone = '';
    public string $address = '';
    public string $city = '';
    public string $country = '';
    public string $status = 'active';
    public string $description = '';

    /** @var \App\Models\User|null */
    public ?User $primaryAdmin = null;
    public array $selectedRoles = [];

    public function mount($id): void
    {
        abort_unless(auth()->user()->isSuperAdmin() || auth()->user()->can('companies.update'), 403);
        $this->company = Company::with(['users.roles'])->findOrFail($id);
        $this->name = $this->company->name;
        $this->slug = $this->company->slug;
        $this->email = $this->company->email ?? '';
        $this->phone = $this->company->phone ?? '';
        $this->address = $this->company->address ?? '';
        $this->city = $this->company->city ?? '';
        $this->country = $this->company->country ?? '';
        $this->status = $this->company->status;
        $this->description = $this->company->description ?? '';

        $this->primaryAdmin = $this->company->primaryAdmin();

        // Map company-specific roles back to global role IDs for the UI (global roles list)
        if ($this->primaryAdmin) {
            $companyRoleIds = $this->primaryAdmin->roles()->pluck('roles.id')->all();
            $companyRoles = Role::whereIn('id', $companyRoleIds)->get();

            $globalIds = [];
            foreach ($companyRoles as $cr) {
                // company role should have same name/guard as global
                $global = Role::where('name', $cr->name)->where('guard_name', $cr->guard_name)->whereNull('company_id')->first();
                if ($global) {
                    $globalIds[] = $global->id;
                } else {
                    // fallback: if role is already global (should not happen for tenant)
                    $globalIds[] = $cr->id;
                }
            }
            $this->selectedRoles = $globalIds;
        } else {
            $this->selectedRoles = [];
        }
    }

    #[Computed]
    public function roles()
    {
        $user = auth()->user();

        return Role::query()
            ->when(! $user->isSuperAdmin(), fn ($q) => $q->where('company_id', $user->company_id))
            ->when($user->isSuperAdmin(), fn ($q) => $q->whereNull('company_id'))
            ->orderBy('name')
            ->get();
    }

    public function save(): void
    {
        $this->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('companies', 'name')->ignore($this->company->id)],
            'slug' => ['required', 'string', 'max:255', 'regex:/^[a-z0-9-]+$/', Rule::unique('companies', 'slug')->ignore($this->company->id)],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'country' => ['nullable', 'string', 'max:100'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'description' => ['nullable', 'string', 'max:500'],
            'selectedRoles' => ['array'],
            'selectedRoles.*' => ['integer', 'exists:roles,id'],
        ]);

        \DB::beginTransaction();
        try {
            $this->company->update([
                'name' => $this->name,
                'slug' => $this->slug,
                'email' => $this->email ?: null,
                'phone' => $this->phone ?: null,
                'address' => $this->address ?: null,
                'city' => $this->city ?: null,
                'country' => $this->country ?: null,
                'status' => $this->status,
                'description' => $this->description ?: null,
            ]);

            // Sync primary admin to duplicated company-specific roles (copy-on-update)
            if ($this->primaryAdmin) {
                $auth = auth()->user();
                if (! empty($this->selectedRoles)) {
                    $allowedIds = Role::whereNull('company_id')->whereIn('id', $this->selectedRoles)->pluck('id')->toArray();
                    if (count($allowedIds) !== count($this->selectedRoles)) {
                        throw new \Illuminate\Validation\ValidationException(
                            validator([], []),
                            ['selectedRoles' => 'One or more selected roles are not allowed.']
                        );
                    }
                }

                $duplicatedRoleIds = [];
                $globalRoles = Role::whereIn('id', $this->selectedRoles)->whereNull('company_id')->get();

                foreach ($globalRoles as $globalRole) {
                    $companyRole = Role::firstOrCreate(
                        ['name' => $globalRole->name, 'guard_name' => $globalRole->guard_name, 'company_id' => $this->company->id],
                        []
                    );

                    // Duplicate permissions of this global role to company-specific permissions
                    $globalPermissions = $globalRole->permissions()->whereNull('company_id')->get();
                    $companyPermissionIds = [];

                    foreach ($globalPermissions as $perm) {
                        $companyPerm = Permission::firstOrCreate(
                            ['name' => $perm->name, 'guard_name' => $perm->guard_name, 'company_id' => $this->company->id],
                            [
                                'description' => $perm->description,
                                'page' => $perm->page,
                                'feature' => $perm->feature,
                                'level' => $perm->level,
                            ]
                        );
                        $companyPermissionIds[] = $companyPerm->id;
                    }

                    // Sync duplicated role's permissions to latest company permissions
                    $companyRole->syncPermissions($companyPermissionIds);
                    $duplicatedRoleIds[] = $companyRole->id;
                }

                $this->primaryAdmin->syncRoles($duplicatedRoleIds);

                // Also ensure other users in same company that had old duplicated roles get their permissions refreshed?
                // Refresh each duplicated role's permissions already handled above via syncPermissions
                app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
            } else {
                // No roles selected -> detach all
                if ($this->primaryAdmin) {
                    $this->primaryAdmin->syncRoles([]);
                }
            }

            \DB::commit();

            session()->flash('success', 'Company updated successfully.');
            $this->redirectRoute('admin.companies.index');
        } catch (\Throwable $th) {
            \DB::rollBack();
            session()->flash('error', 'Failed to update company: '.$th->getMessage());
        }
    }
};
?>

<div>
    <main class="flex-1 overflow-y-auto px-4 sm:px-6 py-6 space-y-6">
        <div class="w-full">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h1 class="font-display text-2xl font-medium tracking-tight text-ink">Edit company</h1>
                    <p class="mt-1 text-sm text-mist">Update tenant and its primary admin roles</p>
                </div>
                <a href="{{ route('admin.companies.index') }}" wire:navigate
                    class="inline-flex shrink-0 items-center gap-2 rounded-lg border border-line bg-surface px-4 py-2.5 text-sm font-medium text-ink hover:border-mist transition">
                    <i class="fa-solid fa-arrow-left text-xs"></i>
                    Back
                </a>
            </div>

            @if (session('error'))
                <div class="mt-4 rounded-xl border border-red-200 bg-red-50 p-4 flex items-center gap-3">
                    <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-red-100 text-red-600 shrink-0"><i class="fa-solid fa-circle-exclamation"></i></span>
                    <p class="text-sm font-medium text-red-700">{{ session('error') }}</p>
                </div>
            @endif

            <form wire:submit="save" class="mt-6 space-y-6">
                <!-- Company info -->
                <div class="rounded-xl border border-line bg-card p-6 space-y-5" style="box-shadow: 0 8px 24px -12px var(--card-shadow);">
                    <h2 class="text-sm font-semibold text-ink flex items-center gap-2"><i class="fa-solid fa-building text-amber-deep"></i> Company information</h2>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="name" class="block text-xs font-medium text-mist mb-1.5">Company name *</label>
                            <input id="name" type="text" wire:model="name" placeholder="e.g. Acme Corp" class="field-input" />
                            @error('name')
                                <p class="mt-1.5 text-xs flex items-center gap-1" style="color:#ef4444;"><i class="fa-solid fa-circle-exclamation text-[10px]"></i> {{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="slug" class="block text-xs font-medium text-mist mb-1.5">Slug *</label>
                            <input id="slug" type="text" wire:model="slug" class="field-input" />
                            @error('slug')
                                <p class="mt-1.5 text-xs flex items-center gap-1" style="color:#ef4444;"><i class="fa-solid fa-circle-exclamation text-[10px]"></i> {{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="email" class="block text-xs font-medium text-mist mb-1.5">Email</label>
                            <input id="email" type="email" wire:model="email" class="field-input" />
                            @error('email')
                                <p class="mt-1.5 text-xs flex items-center gap-1" style="color:#ef4444;"><i class="fa-solid fa-circle-exclamation text-[10px]"></i> {{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="phone" class="block text-xs font-medium text-mist mb-1.5">Phone</label>
                            <input id="phone" type="text" wire:model="phone" class="field-input" />
                        </div>
                        <div class="col-span-2">
                            <label for="address" class="block text-xs font-medium text-mist mb-1.5">Address</label>
                            <input id="address" type="text" wire:model="address" class="field-input" />
                        </div>
                        <div class="col-span-2">
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                <div>
                                    <label for="city" class="block text-xs font-medium text-mist mb-1.5">City</label>
                                    <input id="city" type="text" wire:model="city" class="field-input" />
                                </div>
                                <div>
                                    <label for="country" class="block text-xs font-medium text-mist mb-1.5">Country</label>
                                    <input id="country" type="text" wire:model="country" class="field-input" />
                                </div>
                                <div>
                                    <label for="status" class="block text-xs font-medium text-mist mb-1.5">Status</label>
                                    <select id="status" wire:model="status" class="field-input">
                                        <option value="active">active</option>
                                        <option value="inactive">inactive</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="col-span-2">
                            <label for="description" class="block text-xs font-medium text-mist mb-1.5">Description</label>
                            <textarea id="description" wire:model="description" rows="3" class="field-input resize-none"></textarea>
                        </div>
                    </div>
                </div>

                <!-- Primary admin roles -->
                <div class="rounded-xl border border-line bg-card p-6 space-y-5" style="box-shadow: 0 8px 24px -12px var(--card-shadow);">
                    <h2 class="text-sm font-semibold text-ink flex items-center gap-2"><i class="fa-solid fa-user-shield text-amber-deep"></i> Primary admin <span class="text-xs font-normal text-mist">— update roles (multiple)</span></h2>

                    @if ($this->primaryAdmin)
                        <div class="rounded-lg border border-line bg-surface p-4 flex items-center gap-3">
                            <span class="flex h-10 w-10 items-center justify-center rounded-full bg-amber/20 text-amber-deep font-semibold">{{ strtoupper(substr($this->primaryAdmin->name, 0, 1)) }}</span>
                            <div>
                                <p class="text-sm font-medium text-ink">{{ $this->primaryAdmin->name }}</p>
                                <p class="text-xs text-mist">{{ $this->primaryAdmin->email }}</p>
                            </div>
                            <span class="ml-auto text-xs rounded-full bg-surface-2 px-2.5 py-1 text-mist border border-line">ID {{ $this->primaryAdmin->id }}</span>
                        </div>

                        <div class="border-t border-line pt-5">
                            <div class="flex items-center justify-between mb-1.5">
                                <p class="text-sm font-semibold text-ink">Roles</p>
                                <span class="text-xs text-mist font-mono">{{ count($this->selectedRoles) }} selected</span>
                            </div>
                            <p class="text-xs text-mist mb-4">Superadmin-defined global roles. Tenant will use these to manage their own company roles later.</p>
                            @error('selectedRoles')
                                <p class="mb-3 text-xs flex items-center gap-1" style="color:#ef4444;"><i class="fa-solid fa-circle-exclamation text-[10px]"></i> {{ $message }}</p>
                            @enderror
                            <div class="rounded-xl border border-line divide-y divide-line max-h-60 overflow-y-auto">
                                @forelse ($this->roles as $role)
                                    <label class="flex items-center gap-3 px-4 py-3 text-sm text-ink hover:bg-surface transition select-none cursor-pointer">
                                        <input type="checkbox" wire:model="selectedRoles" value="{{ $role->id }}" class="h-3.5 w-3.5 rounded border-line bg-surface accent-amber" />
                                        <span class="flex-1">{{ $role->name }}</span>
                                        <span class="text-xs font-mono text-mist">{{ $role->guard_name }}</span>
                                        <span class="text-[10px] rounded-full bg-surface-2 px-2 py-0.5">global</span>
                                    </label>
                                @empty
                                    <p class="px-4 py-8 text-center text-sm text-mist">No global roles available. Create global roles first.</p>
                                @endforelse
                            </div>
                        </div>
                    @else
                        <div class="rounded-lg border border-dashed border-line p-8 text-center">
                            <p class="text-sm text-mist">This company has no users yet. Create a user via Users → New user or recreate via CompanyService.</p>
                        </div>
                    @endif
                </div>

                <div class="flex items-center gap-3">
                    <button type="submit" wire:loading.attr="disabled" class="rounded-lg bg-amber px-4 py-2.5 text-sm font-semibold text-on-amber hover:brightness-95 transition disabled:opacity-50 disabled:cursor-wait">
                        Save changes
                    </button>
                    <a href="{{ route('admin.companies.index') }}" wire:navigate class="rounded-lg border border-line bg-surface px-4 py-2.5 text-sm font-medium text-ink hover:border-mist transition">
                        Cancel
                    </a>
                </div>
            </form>
        </div>
    </main>
</div>
