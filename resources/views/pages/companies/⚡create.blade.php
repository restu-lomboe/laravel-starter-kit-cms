<?php

use App\Models\Role;
use App\Services\CompanyService;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component {
    // Company fields
    public string $name = '';
    public string $slug = '';
    public string $email = '';
    public string $phone = '';
    public string $address = '';
    public string $city = '';
    public string $country = '';
    public string $status = 'active';
    public string $description = '';

    // Admin user fields
    public string $admin_name = '';
    public string $admin_email = '';
    public string $admin_password = '';
    public string $admin_password_confirmation = '';
    public array $selectedRoles = [];

    #[Computed]
    public function roles()
    {
        $user = auth()->user();
        return Role::query()
            ->when(!$user->isSuperAdmin(), fn($q) => $q->where('company_id', $user->company_id))
            ->when($user->isSuperAdmin(), fn($q) => $q->whereNull('company_id'))
            ->orderBy('name')
            ->get();
    }

    public function save(CompanyService $service): void
    {
        abort_unless(auth()->user()->isSuperAdmin() || auth()->user()->can('companies.create'), 403);

        $this->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('companies', 'name')],
            'slug' => ['nullable', 'string', 'max:255', 'regex:/^[a-z0-9-]+$/', Rule::unique('companies', 'slug')],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'country' => ['nullable', 'string', 'max:100'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'description' => ['nullable', 'string', 'max:500'],
            'admin_name' => ['required', 'string', 'max:255'],
            'admin_email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'admin_password' => ['required', 'string', 'min:8', 'confirmed'],
            'admin_password_confirmation' => ['required'],
            'selectedRoles' => ['array'],
            'selectedRoles.*' => ['integer', 'exists:roles,id'],
        ]);

        try {
            [$company, $user] = $service->createCompanyWithAdmin(
                [
                    'name' => $this->name,
                    'slug' => $this->slug ?: null,
                    'email' => $this->email ?: null,
                    'phone' => $this->phone ?: null,
                    'address' => $this->address ?: null,
                    'city' => $this->city ?: null,
                    'country' => $this->country ?: null,
                    'status' => $this->status,
                    'description' => $this->description ?: null,
                ],
                [
                    'name' => $this->admin_name,
                    'email' => $this->admin_email,
                    'password' => $this->admin_password,
                ],
                array_map('intval', $this->selectedRoles),
            );

            session()->flash('success', "Company '{$company->name}' and admin '{$user->email}' created successfully.");
            $this->redirectRoute('admin.companies.index');
        } catch (\Throwable $th) {
            session()->flash('error', 'Failed to create company: ' . $th->getMessage());
        }
    }
};
?>

<div>
    <main class="flex-1 overflow-y-auto px-4 sm:px-6 py-6 space-y-6">
        <div class="w-full">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h1 class="font-display text-2xl font-medium tracking-tight text-ink">Create company</h1>
                    <p class="mt-1 text-sm text-mist">Add a new tenant and its initial admin user with roles</p>
                </div>
                <a href="{{ route('admin.companies.index') }}" wire:navigate
                    class="inline-flex shrink-0 items-center gap-2 rounded-lg border border-line bg-surface px-4 py-2.5 text-sm font-medium text-ink hover:border-mist transition">
                    <i class="fa-solid fa-arrow-left text-xs"></i>
                    Back
                </a>
            </div>

            @if (session('error'))
                <div class="mt-4 rounded-xl border border-red-200 bg-red-50 p-4 flex items-center gap-3">
                    <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-red-100 text-red-600 shrink-0"><i
                            class="fa-solid fa-circle-exclamation"></i></span>
                    <p class="text-sm font-medium text-red-700">{{ session('error') }}</p>
                </div>
            @endif

            <form wire:submit="save" class="mt-6 space-y-6">
                <!-- Company info -->
                <div class="rounded-xl border border-line bg-card p-6 space-y-5"
                    style="box-shadow: 0 8px 24px -12px var(--card-shadow);">
                    <h2 class="text-sm font-semibold text-ink flex items-center gap-2"><i
                            class="fa-solid fa-building text-amber-deep"></i> Company information</h2>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="name" class="block text-xs font-medium text-mist mb-1.5">Company name
                                *</label>
                            <input id="name" type="text" wire:model="name" placeholder="e.g. Acme Corp"
                                class="field-input" />
                            @error('name')
                                <p class="mt-1.5 text-xs flex items-center gap-1" style="color:#ef4444;"><i
                                        class="fa-solid fa-circle-exclamation text-[10px]"></i> {{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="slug" class="block text-xs font-medium text-mist mb-1.5">Slug</label>
                            <input id="slug" type="text" wire:model="slug" placeholder="auto from name if empty"
                                class="field-input" />
                            @error('slug')
                                <p class="mt-1.5 text-xs flex items-center gap-1" style="color:#ef4444;"><i
                                        class="fa-solid fa-circle-exclamation text-[10px]"></i> {{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="email" class="block text-xs font-medium text-mist mb-1.5">Company
                                email</label>
                            <input id="email" type="email" wire:model="email" placeholder="contact@company.com"
                                class="field-input" />
                            @error('email')
                                <p class="mt-1.5 text-xs flex items-center gap-1" style="color:#ef4444;"><i
                                        class="fa-solid fa-circle-exclamation text-[10px]"></i> {{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="phone" class="block text-xs font-medium text-mist mb-1.5">Phone</label>
                            <input id="phone" type="text" wire:model="phone" placeholder="+62 ..."
                                class="field-input" />
                            @error('phone')
                                <p class="mt-1.5 text-xs flex items-center gap-1" style="color:#ef4444;"><i
                                        class="fa-solid fa-circle-exclamation text-[10px]"></i> {{ $message }}</p>
                            @enderror
                        </div>
                        <div class="col-span-2">
                            <label for="address" class="block text-xs font-medium text-mist mb-1.5">Address</label>
                            <input id="address" type="text" wire:model="address" placeholder="Street address"
                                class="field-input" />
                            @error('address')
                                <p class="mt-1.5 text-xs flex items-center gap-1" style="color:#ef4444;"><i
                                        class="fa-solid fa-circle-exclamation text-[10px]"></i> {{ $message }}</p>
                            @enderror
                        </div>
                        <div class="col-span-2">
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                <div>
                                    <label for="city"
                                        class="block text-xs font-medium text-mist mb-1.5">City</label>
                                    <input id="city" type="text" wire:model="city" placeholder="Jakarta"
                                        class="field-input" />
                                </div>
                                <div>
                                    <label for="country"
                                        class="block text-xs font-medium text-mist mb-1.5">Country</label>
                                    <input id="country" type="text" wire:model="country" placeholder="Indonesia"
                                        class="field-input" />
                                </div>
                                <div>
                                    <label for="status"
                                        class="block text-xs font-medium text-mist mb-1.5">Status</label>
                                    <select id="status" wire:model="status" class="field-input">
                                        <option value="active">active</option>
                                        <option value="inactive">inactive</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="col-span-2">
                            <label for="description"
                                class="block text-xs font-medium text-mist mb-1.5">Description</label>
                            <textarea id="description" wire:model="description" rows="2" placeholder="Brief description…"
                                class="field-input resize-none"></textarea>
                        </div>
                    </div>
                </div>

                <!-- Admin user -->
                <div class="rounded-xl border border-line bg-card p-6 space-y-5"
                    style="box-shadow: 0 8px 24px -12px var(--card-shadow);">
                    <h2 class="text-sm font-semibold text-ink flex items-center gap-2"><i
                            class="fa-solid fa-user-shield text-amber-deep"></i> Initial admin user <span
                            class="text-xs font-normal text-mist">(will be assigned to this company)</span></h2>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="admin_name" class="block text-xs font-medium text-mist mb-1.5">Admin name
                                *</label>
                            <input id="admin_name" type="text" wire:model="admin_name" placeholder="e.g. Budi"
                                class="field-input" />
                            @error('admin_name')
                                <p class="mt-1.5 text-xs flex items-center gap-1" style="color:#ef4444;"><i
                                        class="fa-solid fa-circle-exclamation text-[10px]"></i> {{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="admin_email" class="block text-xs font-medium text-mist mb-1.5">Admin email
                                *</label>
                            <input id="admin_email" type="email" wire:model="admin_email"
                                placeholder="admin@company.com" class="field-input" />
                            @error('admin_email')
                                <p class="mt-1.5 text-xs flex items-center gap-1" style="color:#ef4444;"><i
                                        class="fa-solid fa-circle-exclamation text-[10px]"></i> {{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="admin_password" class="block text-xs font-medium text-mist mb-1.5">Password
                                *</label>
                            <input id="admin_password" type="password" wire:model="admin_password"
                                placeholder="min 8 chars" class="field-input" />
                            @error('admin_password')
                                <p class="mt-1.5 text-xs flex items-center gap-1" style="color:#ef4444;"><i
                                        class="fa-solid fa-circle-exclamation text-[10px]"></i> {{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="admin_password_confirmation"
                                class="block text-xs font-medium text-mist mb-1.5">Confirm password *</label>
                            <input id="admin_password_confirmation" type="password"
                                wire:model="admin_password_confirmation" placeholder="repeat password"
                                class="field-input" />
                        </div>
                    </div>

                    <div class="border-t border-line pt-5">
                        <div class="flex items-center justify-between mb-1.5">
                            <p class="text-sm font-semibold text-ink">Assign roles</p>
                            <span class="text-xs text-mist font-mono">{{ count($this->selectedRoles) }}
                                selected</span>
                        </div>
                        <p class="text-xs text-mist mb-4">Choose one or more roles for this admin (roles are
                            pre-defined by superadmin)</p>
                        @error('selectedRoles')
                            <p class="mb-3 text-xs flex items-center gap-1" style="color:#ef4444;"><i
                                    class="fa-solid fa-circle-exclamation text-[10px]"></i> {{ $message }}</p>
                        @enderror
                        <div class="rounded-xl border border-line divide-y divide-line max-h-60 overflow-y-auto">
                            @forelse ($this->roles as $role)
                                <label
                                    class="flex items-center gap-3 px-4 py-3 text-sm text-ink hover:bg-surface transition select-none cursor-pointer">
                                    <input type="checkbox" wire:model="selectedRoles" value="{{ $role->id }}"
                                        class="h-3.5 w-3.5 rounded border-line bg-surface accent-amber" />
                                    <span class="flex-1">{{ $role->name }}</span>
                                    <span class="text-xs font-mono text-mist">{{ $role->guard_name }}</span>
                                    @if ($role->company_id)
                                        <span class="text-[10px] rounded-full bg-amber/20 px-2 py-0.5">tenant</span>
                                    @else
                                        <span class="text-[10px] rounded-full bg-surface-2 px-2 py-0.5">global</span>
                                    @endif
                                </label>
                            @empty
                                <p class="px-4 py-8 text-center text-sm text-mist">No roles available. Superadmin
                                    should create roles first (global roles will appear here).</p>
                            @endforelse
                        </div>
                        <p class="mt-2 text-[11px] text-mist">Tip: Tenant users can later create their own company
                            roles from superadmin-defined permissions. Initial admin roles here are global roles.</p>
                    </div>
                </div>

                <div class="flex items-center gap-3">
                    <button type="submit" wire:loading.attr="disabled"
                        class="rounded-lg bg-amber px-4 py-2.5 text-sm font-semibold text-on-amber hover:brightness-95 transition disabled:opacity-50 disabled:cursor-wait">
                        Create company + admin
                    </button>
                    <a href="{{ route('admin.companies.index') }}" wire:navigate
                        class="rounded-lg border border-line bg-surface px-4 py-2.5 text-sm font-medium text-ink hover:border-mist transition">
                        Cancel
                    </a>
                </div>
            </form>
        </div>
    </main>
</div>
