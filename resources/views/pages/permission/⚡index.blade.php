<?php

use App\Models\Permission;
use Livewire\Component;

new class extends Component {

    public function delete(int $id): void
    {
        abort_unless(auth()->user()->can('permission.delete'), 403);
        $user = auth()->user();

        $permission = Permission::findOrFail($id);

        // Tenant isolation: can only delete own company's permission (but only superadmin can actually delete global)
        if (! $user->isSuperAdmin() && $permission->company_id !== $user->company_id) {
            abort(403, 'You cannot delete this permission.');
        }
        if ($permission->company_id === null && ! $user->isSuperAdmin()) {
            abort(403, 'Only superadmin can delete global permissions.');
        }

        \DB::transaction(function () use ($permission) {
            // If global, delete all per-company duplicates
            if ($permission->company_id === null) {
                Permission::where('name', $permission->name)->where('guard_name', $permission->guard_name)->whereNotNull('company_id')->delete();
            }
            $permission->delete();
        });

        session()->flash('success', 'Permission deleted successfully.');

        $this->redirectRoute('admin.permission.index');
    }

    public function render()
    {
        return $this->view([
            'model' => Permission::class,
            'scope' => 'forAuthUserCompany',
            'columns' => [
                'no' => '#',
                'name' => 'Name',
                'description' => 'Description',
                'page' => 'Page',
                'feature' => 'Feature',
                'level' => 'Level',
                'created_at' => 'Created At',
                'actions' => 'Actions',
            ],
            'formatters' => [
                'created_at' => 'date',
            ],
            'formatterOptions' => [
                'created_at' => [
                    'format' => 'd M Y h:i A',  // Any PHP date format string
                ],
            ],
            'customColumns' => [
                'actions' => 'components.admin.permissions.action',
            ],
            'unsortable' => ['actions'],
            'searchable' => ['name', 'description'],
        ]);
    }
};
?>

<div>
    <main class="flex-1 overflow-y-auto px-4 sm:px-6 py-6 space-y-6">

        <div class="flex items-start justify-between gap-4">
            <div>
                <h1 class="font-display text-2xl font-medium tracking-tight text-ink">Permissions</h1>
                <p class="mt-1 text-sm text-mist">Manage the granular permissions available across the app</p>
            </div>
            @can('permission.create')
                <a href="{{ route('admin.permission.create') }}" wire:navigate
                    class="inline-flex shrink-0 items-center gap-2 rounded-lg bg-amber px-4 py-2.5 text-sm font-semibold text-on-amber hover:brightness-95 transition">
                    <i class="fa-solid fa-plus text-xs"></i>
                    New permission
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
