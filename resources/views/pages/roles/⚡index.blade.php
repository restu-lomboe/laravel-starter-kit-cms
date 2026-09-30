<?php

use App\Models\Role;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component {
    use WithPagination;

    #[Url]
    public string $search = '';

    #[Computed]
    public function roles()
    {
        $user = auth()->user();

        return Role::query()
            ->when($this->search !== '', fn ($query) => $query->where('name', 'like', '%'.$this->search.'%'))
            // Tenant isolation: superadmin sees global roles (company_id null) + all; tenant sees only own company roles
            ->when(! $user->isSuperAdmin(), fn ($q) => $q->where('company_id', $user->company_id))
            ->when($user->isSuperAdmin(), fn ($q) => $q->whereNull('company_id'))
            ->withCount('permissions')
            ->withCount('users')
            ->orderBy('name')
            ->paginate(10);
    }

    public function delete(int $id): void
    {
        abort_unless(auth()->user()->can('roles.delete'), 403);

        $role = Role::findOrFail($id);
        $user = auth()->user();
        if (! $user->isSuperAdmin() && $role->company_id !== $user->company_id) {
            abort(403, 'You cannot delete this role.');
        }
        if (! $user->isSuperAdmin() && $role->company_id === null) {
            abort(403, 'Global roles can only be deleted by super admin.');
        }
        // Tenant: role with most permissions cannot be deleted
        if (! $user->isSuperAdmin() && $role->company_id !== null) {
            $maxCount = Role::where('company_id', $role->company_id)->withCount('permissions')->orderByDesc('permissions_count')->first()?->permissions_count;
            $roleCount = $role->permissions()->count();
            if ($maxCount !== null && $roleCount === $maxCount && $maxCount > 0) {
                abort(403, 'Main role with most permissions cannot be deleted.');
            }
        }

        $role->delete();

        session()->flash('success', 'Role deleted successfully.');

        $this->redirectRoute('admin.roles.index');
    }

    public function render()
    {
        return $this->view([
            'model' => Role::class,
            'scope' => 'forAuthUserCompany',
            'columns' => [
                'no' => '#',
                'name' => 'Name',
                'permissions' => 'Permissions',
                'created_at' => 'Created At',
                'actions' => 'Actions',
            ],
            'formatters' => [
                'created_at' => 'date',
            ],
            'formatterOptions' => [
                'created_at' => [
                    'format' => 'd M Y',  // Any PHP date format string
                ],
            ],
            'customColumns' => [
                'permissions' => 'components.admin.role.permissions',
                'actions' => 'components.admin.role.action',
            ],
            'unsortable' => ['actions', 'permissions'],
            'searchable' => ['name'],
        ]);
    }
};
?>

<div>
    <main class="flex-1 overflow-y-auto px-4 sm:px-6 py-6 space-y-6">

        <div class="flex items-start justify-between gap-4">
            <div>
                <h1 class="font-display text-2xl font-medium tracking-tight text-ink">Roles</h1>
                <p class="mt-1 text-sm text-mist">
                    @if(auth()->user()->isSuperAdmin())
                        Global roles — managed by super admin (tenant roles are per-company)
                    @else
                        Company roles — create roles from superadmin-defined permissions
                    @endif
                </p>
            </div>
            @can('roles.create')
                <a href="{{ route('admin.roles.create') }}" wire:navigate
                    class="inline-flex shrink-0 items-center gap-2 rounded-lg bg-amber px-4 py-2.5 text-sm font-semibold text-on-amber hover:brightness-95 transition">
                    <i class="fa-solid fa-plus text-xs"></i>
                    New role
                </a>
            @endcan
        </div>

        @include('components.messages')

        <livewire:livewire-datatable
            :model="$model"
            :scope="$scope"
            :columns="$columns"
            :searchable="$searchable"
            :customColumns="$customColumns"
            :unsortable="$unsortable"
            :formatters="$formatters"
            :formatterOptions="$formatterOptions"
            :theme="[
                'search_wrapper' => 'pb-4 px-3 pt-3 flex flex-col sm:flex-row items-center justify-between gap-4 dark:bg-surface bg-white',
                'table_wrapper' => 'overflow-x-auto border border-gray-200 dark:border-gray-700 shadow dark:bg-surface bg-white',
                'filter_panel' => 'transition duration-300 ease-in-out p-4 border-r border-gray-200 dark:border-gray-700 dark:bg-surface bg-white',
                'pagination_wrapper' => 'p-4 bg-white dark:bg-surface',
                'td_description' => 'w-50 !whitespace-normal flex flex-row items-center gap-2 flex-shrink break-words',
            ]"/>
    </main>
</div>
