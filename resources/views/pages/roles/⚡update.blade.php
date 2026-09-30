<?php

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component {
    public int $roleId;
    public string $name = '';
    public string $guard_name = 'web';
    public array $selectedPermissions = [];
    public string $permissionSearch = '';

    public function mount($id): void
    {
        $role = Role::findOrFail($id);

        // Tenant isolation: can only edit own company's roles (superadmin can edit any/global)
        $user = auth()->user();
        if (!$user->isSuperAdmin() && $role->company_id !== $user->company_id) {
            abort(403, 'You cannot edit this role.');
        }
        // Prevent tenant editing global Super Admin role
        if (!$user->isSuperAdmin() && $role->company_id === null) {
            abort(403, 'Global roles can only be edited by super admin.');
        }

        // Tenant: role with most permissions (main role) cannot be edited
        if (!$user->isSuperAdmin() && $role->company_id !== null) {
            $maxCount = Role::where('company_id', $role->company_id)->withCount('permissions')->orderByDesc('permissions_count')->first()?->permissions_count;
            $roleCount = $role->permissions()->count();
            if ($maxCount !== null && $roleCount === $maxCount && $maxCount > 0) {
                abort(403, 'Main role with most permissions cannot be edited.');
            }
        }

        $this->roleId = $role->id;
        $this->name = $role->name;
        $this->guard_name = $role->guard_name;
        $this->selectedPermissions = $role->permissions()->pluck('permissions.id')->all();
    }

    #[Computed]
    public function permissions()
    {
        $role = Role::find($this->roleId);

        if ($role && $role->company_id !== null) {
            // Tenant: only permissions that are assigned to any role of this company (superadmin-assigned set)
            $companyRoleIds = Role::where('company_id', $role->company_id)->pluck('id');
            $permissionIds = \DB::table('role_has_permissions')->whereIn('role_id', $companyRoleIds)->pluck('permission_id')->unique()->toArray();

            if (empty($permissionIds)) {
                return collect();
            }

            return Permission::whereIn('id', $permissionIds)->where('company_id', $role->company_id)->orderBy('page')->orderBy('feature')->orderBy('level')->get();
        }

        return Permission::query()->forAuthUserCompany()->orderBy('page')->orderBy('feature')->orderBy('level')->get();
    }

    #[Computed]
    public function filteredPermissions()
    {
        $query = trim($this->permissionSearch);

        if ($query === '') {
            return $this->permissions;
        }

        return $this->permissions
            ->filter(function ($permission) use ($query) {
                return str_contains(strtolower($permission->name . ' ' . $permission->page . ' ' . $permission->feature . ' ' . $permission->level), strtolower($query));
            })
            ->values();
    }

    public function togglePage(string $page): void
    {
        $key = $page ?? '';

        $pageIds = $this->permissions->filter(fn($permission) => ($permission->page ?? '') === $key)->pluck('id')->map(fn($id) => (int) $id)->all();

        $this->toggleIds($pageIds);
    }

    public function toggleIds(array $ids): void
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));

        if (empty($ids)) {
            return;
        }

        $selected = array_map('intval', $this->selectedPermissions);

        if (empty(array_diff($ids, $selected))) {
            $this->selectedPermissions = array_values(array_diff($selected, $ids));
        } else {
            $this->selectedPermissions = array_values(array_unique(array_merge($selected, $ids)));
        }
    }

    public function selectAllVisible(): void
    {
        $visibleIds = $this->filteredPermissions->pluck('id')->map(fn($id) => (int) $id)->all();
        $this->selectedPermissions = array_values(array_unique(array_merge(array_map('intval', $this->selectedPermissions), $visibleIds)));
    }

    public function clearSelection(): void
    {
        $this->selectedPermissions = [];
    }

    public function save(): void
    {
        $role = Role::findOrFail($this->roleId);

        // Double-check main role protection on save
        $user = auth()->user();
        if (!$user->isSuperAdmin() && $role->company_id !== null) {
            $maxCount = Role::where('company_id', $role->company_id)->withCount('permissions')->orderByDesc('permissions_count')->first()?->permissions_count;
            $roleCount = $role->permissions()->count();
            if ($maxCount !== null && $roleCount === $maxCount && $maxCount > 0) {
                abort(403, 'Main role with most permissions cannot be edited.');
            }
        }

        $companyId = $role->company_id;

        $this->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('roles', 'name')->where(fn($query) => $query->where('guard_name', $this->guard_name)->where('company_id', $companyId))->ignore($this->roleId)],
            'guard_name' => ['required', 'string', Rule::in(array_keys(config('auth.guards')))],
            'selectedPermissions' => ['array'],
            'selectedPermissions.*' => ['integer', 'exists:permissions,id'],
        ]);

        if (!empty($this->selectedPermissions)) {
            $roleForCheck = Role::findOrFail($this->roleId);
            if ($roleForCheck->company_id === null) {
                $allowed = Permission::whereNull('company_id')->whereIn('id', $this->selectedPermissions)->pluck('id')->toArray();
            } else {
                $companyRoleIds = Role::where('company_id', $roleForCheck->company_id)->pluck('id');
                $allowedIds = \DB::table('role_has_permissions')->whereIn('role_id', $companyRoleIds)->pluck('permission_id')->unique()->toArray();
                $allowed = Permission::whereIn('id', $allowedIds)->whereIn('id', $this->selectedPermissions)->pluck('id')->toArray();
            }
            if (count($allowed) !== count($this->selectedPermissions)) {
                $this->addError('selectedPermissions', 'One or more permissions are not from your company.');
                return;
            }
        }

        \DB::beginTransaction();
        try {
            $role = Role::findOrFail($this->roleId);

            $role->update([
                'name' => $this->name,
                'guard_name' => $this->guard_name,
            ]);

            $role->syncPermissions(array_map('intval', $this->selectedPermissions));
            \DB::commit();

            session()->flash('success', 'Role updated successfully.');
            $this->redirectRoute('admin.roles.index');
        } catch (\Throwable $th) {
            \DB::rollBack();
            session()->flash('error', $th->getMessage());
        }
    }
};
?>

<div>
    <main class="flex-1 overflow-y-auto px-4 sm:px-6 py-6 space-y-6">
        <div class="w-full">

            <div class="flex items-start justify-between gap-4">
                <div>
                    <h1 class="font-display text-2xl font-medium tracking-tight text-ink">Edit role</h1>
                    <p class="mt-1 text-sm text-mist">Update the role and its permissions</p>
                </div>
                <a href="{{ route('admin.roles.index') }}" wire:navigate
                    class="inline-flex shrink-0 items-center gap-2 rounded-lg border border-line bg-surface px-4 py-2.5 text-sm font-medium text-ink hover:border-mist transition">
                    <i class="fa-solid fa-arrow-left text-xs"></i>
                    Back
                </a>
            </div>

            <form wire:submit="save" class="mt-6 rounded-xl border border-line bg-card p-6 space-y-5"
                style="box-shadow: 0 8px 24px -12px var(--card-shadow);">

                <div>
                    <label for="name" class="block text-xs font-medium text-mist mb-1.5">Role name</label>
                    <input id="name" type="text" wire:model="name" placeholder="e.g. editor"
                        class="field-input" />
                    @error('name')
                        <p class="mt-1.5 text-xs flex items-center gap-1" style="color:#ef4444;">
                            <i class="fa-solid fa-circle-exclamation text-[10px]"></i>
                            {{ $message }}
                        </p>
                    @enderror
                </div>

                <div>
                    <label for="guard_name" class="block text-xs font-medium text-mist mb-1.5">Guard</label>
                    <select id="guard_name" wire:model="guard_name" class="field-input">
                        @foreach (array_keys(config('auth.guards')) as $guard)
                            <option value="{{ $guard }}">{{ $guard }}</option>
                        @endforeach
                    </select>
                    @error('guard_name')
                        <p class="mt-1.5 text-xs flex items-center gap-1" style="color:#ef4444;">
                            <i class="fa-solid fa-circle-exclamation text-[10px]"></i>
                            {{ $message }}
                        </p>
                    @enderror
                </div>

                <div class="border-t border-line pt-5">
                    <div class="flex flex-wrap items-start justify-between gap-3 mb-1.5">
                        <div>
                            <p class="text-sm font-semibold text-ink">Permissions</p>
                            <p class="text-xs text-mist mt-0.5">Select the permissions this role will have</p>
                        </div>
                        <span
                            class="inline-flex items-center gap-1.5 rounded-full border border-line bg-surface px-2.5 py-1 text-xs text-mist font-mono">
                            <i class="fa-solid fa-key text-[10px] text-amber-deep"></i>
                            {{ count($this->selectedPermissions) }} of {{ $this->permissions->count() }} selected
                        </span>
                    </div>

                    @error('selectedPermissions')
                        <p class="mb-3 text-xs flex items-center gap-1" style="color:#ef4444;">
                            <i class="fa-solid fa-circle-exclamation text-[10px]"></i>
                            {{ $message }}
                        </p>
                    @enderror

                    <div class="mt-3 flex flex-col sm:flex-row gap-2">
                        <div class="relative flex-1">
                            <i
                                class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-mist text-xs"></i>
                            <input type="text" wire:model.live.debounce.200ms="permissionSearch"
                                placeholder="Search by name, page, feature, or level…"
                                class="w-full rounded-lg border border-line bg-surface pl-9 pr-9 py-2 text-sm text-ink placeholder-mist/60 outline-none focus:border-amber focus:ring-1 focus:ring-amber transition" />
                            @if ($permissionSearch !== '')
                                <button type="button" wire:click="$set('permissionSearch', '')"
                                    class="absolute right-2.5 top-1/2 -translate-y-1/2 text-mist hover:text-ink transition"
                                    aria-label="Clear search">
                                    <i class="fa-solid fa-xmark text-xs"></i>
                                </button>
                            @endif
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <button type="button" wire:click="selectAllVisible"
                                class="inline-flex items-center gap-1.5 rounded-lg border border-line bg-surface px-3 py-2 text-xs font-medium text-ink hover:border-amber hover:text-amber-deep transition">
                                <i class="fa-solid fa-check-double text-[10px]"></i>
                                Select visible
                            </button>
                            <button type="button" wire:click="clearSelection"
                                class="inline-flex items-center gap-1.5 rounded-lg border border-line bg-surface px-3 py-2 text-xs font-medium text-mist hover:border-mist hover:text-ink transition">
                                <i class="fa-solid fa-rotate-left text-[10px]"></i>
                                Clear
                            </button>
                        </div>
                    </div>

                    <div
                        class="mt-3 space-y-3 rounded-xl border border-line bg-surface p-3 sm:p-4 max-h-96 overflow-y-auto [&::-webkit-scrollbar]:w-3 [&::-webkit-scrollbar-track]:bg-gray-100 [&::-webkit-scrollbar-thumb]:bg-amber/80 dark:[&::-webkit-scrollbar-track]:bg-neutral-700 dark:[&::-webkit-scrollbar-thumb]:bg-amber/80 [&::-webkit-scrollbar-thumb]:rounded-full [&::-webkit-scrollbar-thumb]:border-2 [&::-webkit-scrollbar-thumb]:border-white dark:[&::-webkit-scrollbar-thumb]:border-neutral-700">
                        @if ($this->permissions->isEmpty())
                            <div
                                class="max-w-sm w-full min-h-75 flex flex-col justify-center mx-auto px-6 py-8 text-center">
                                <div
                                    class="flex justify-center items-center size-11 bg-card border border-line rounded-xl mx-auto">
                                    <i class="fa-solid fa-key text-mist"></i>
                                </div>

                                <h2 class="mt-4 font-semibold text-ink">
                                    No Permissions Available
                                </h2>
                                <p class="mt-1.5 text-sm text-mist">
                                    Create a new permission to get started
                                </p>

                                <div class="mt-4 flex justify-center">
                                    @can('permission.create')
                                        <a href="{{ route('admin.permission.create') }}" wire:navigate
                                            class="inline-flex items-center gap-2 text-xs text-amber-deep hover:text-ink transition">
                                            <i class="fa-solid fa-plus text-[10px]"></i>
                                            Create the first permission
                                        </a>
                                    @endcan
                                </div>
                            </div>
                        @elseif ($this->filteredPermissions->isEmpty())
                            <div class="mx-auto max-w-sm px-6 py-8 text-center">
                                <div
                                    class="flex justify-center items-center size-11 bg-card border border-line rounded-xl mx-auto">
                                    <i class="fa-solid fa-magnifying-glass text-mist"></i>
                                </div>
                                <h2 class="mt-4 font-semibold text-ink">No matching permissions</h2>
                                <p class="mt-1.5 text-sm text-mist">No permissions match “{{ $permissionSearch }}”. Try
                                    another keyword.</p>
                                <button type="button" wire:click="$set('permissionSearch', '')"
                                    class="mt-4 inline-flex items-center gap-2 text-xs text-amber-deep hover:text-ink transition">
                                    <i class="fa-solid fa-rotate-left text-[10px]"></i>
                                    Clear search
                                </button>
                            </div>
                        @else
                            @foreach ($this->filteredPermissions->groupBy('page') as $page => $pagePermissions)
                                @php
                                    $pageIds = $pagePermissions->pluck('id')->map(fn($id) => (int) $id)->all();
                                    $selectedIds = array_map('intval', $this->selectedPermissions);
                                    $pageSelected = count(array_intersect($pageIds, $selectedIds));
                                    $pageAllSelected = $pageSelected === count($pageIds);
                                @endphp
                                <div wire:key="perm-page-{{ md5($page ?? 'general') }}" class="rounded-xl border border-line bg-card overflow-hidden">
                                    <div
                                        class="flex items-center justify-between gap-3 px-4 py-3 border-b border-line bg-surface/60">
                                        <div class="flex min-w-0 items-center gap-2.5">
                                            <span
                                                class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-amber/10 text-amber-deep">
                                                <i class="fa-solid fa-folder-tree text-xs"></i>
                                            </span>
                                            <div class="min-w-0">
                                                <h3 class="truncate text-sm font-semibold text-ink">
                                                    {{ $page ?? 'General' }}</h3>
                                                <p class="text-[11px] text-mist font-mono">
                                                    {{ $pageSelected }}/{{ count($pageIds) }} selected</p>
                                            </div>
                                        </div>
                                        <button type="button" wire:click="toggleIds({{ Js::from($pageIds) }})"
                                            class="inline-flex shrink-0 items-center gap-1.5 rounded-lg border px-2.5 py-1.5 text-[11px] font-medium transition {{ $pageAllSelected ? 'border-amber bg-amber/10 text-amber-deep' : 'border-line text-mist hover:border-amber hover:text-amber-deep' }}">
                                            <i
                                                class="fa-solid {{ $pageAllSelected ? 'fa-square-check' : 'fa-square-plus' }} text-[10px]"></i>
                                            {{ $pageAllSelected ? 'Deselect' : 'Select all' }}
                                        </button>
                                    </div>
                                    <div wire:loading.class="blur-xs"
                                        wire:target="toggleIds({{ Js::from($pageIds) }}), selectAllVisible, clearSelection"
                                        class="space-y-4 px-4 py-3">
                                        @foreach ($pagePermissions->groupBy('feature') as $feature => $featurePermissions)
                                            <div>
                                                <p
                                                    class="mb-2 flex items-center gap-1.5 text-[11px] font-semibold uppercase tracking-wide text-mist">
                                                    {{ $feature ?? 'No Feature' }}
                                                </p>
                                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                                    @foreach ($featurePermissions as $permission)
                                                        <label wire:key="perm-{{ $permission->id }}"
                                                            class="group flex cursor-pointer items-start gap-2.5 rounded-lg border px-3 py-2 transition {{ in_array($permission->id, $this->selectedPermissions) ? 'border-amber bg-amber/10' : 'border-line bg-surface hover:border-amber/60' }}">
                                                            <input type="checkbox" wire:model.live="selectedPermissions"
                                                                value="{{ $permission->id }}"
                                                                class="h-4 w-4 shrink-0 rounded border-line accent-amber mt-1" />
                                                            <span class="min-w-0 flex-1">
                                                                <span
                                                                    class="block truncate text-[13px] font-medium text-ink flex items-center gap-1">
                                                                    {{ $permission->name }}
                                                                    <span
                                                                        class="block text-[11px] text-mist font-mono">
                                                                        ({{ $permission->level }})
                                                                    </span>
                                                                </span>
                                                                <span class="block text-[11px] text-mist font-mono">
                                                                    {{ $permission->description }}
                                                                </span>
                                                            </span>
                                                            @if (in_array($permission->id, $this->selectedPermissions))
                                                                <i
                                                                    class="fa-solid fa-check shrink-0 text-[11px] text-amber-deep mt-1"></i>
                                                            @endif
                                                        </label>
                                                    @endforeach
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        @endif
                    </div>
                    <p class="mt-2 text-[11px] text-mist">Tip: use search to narrow the list, then “Select visible” to
                        bulk-assign the filtered permissions.</p>
                </div>

                <div class="border-t border-line pt-5 flex items-center gap-3">
                    <button type="submit" wire:loading.attr="disabled"
                        class="rounded-lg bg-amber px-4 py-2.5 text-sm font-semibold text-on-amber hover:brightness-95 transition disabled:opacity-50 disabled:cursor-wait">
                        Save changes
                    </button>
                    <a href="{{ route('admin.roles.index') }}" wire:navigate
                        class="rounded-lg border border-line bg-surface px-4 py-2.5 text-sm font-medium text-ink hover:border-mist transition">
                        Cancel
                    </a>
                </div>
            </form>
        </div>
    </main>
</div>
