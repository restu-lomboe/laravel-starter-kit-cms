<?php

use App\Models\Company;
use Livewire\Component;

new class extends Component {

    public function delete(int $id): void
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);

        $company = Company::findOrFail($id);
        $company->delete();

        session()->flash('success', 'Company deleted successfully.');
        $this->redirectRoute('admin.companies.index');
    }

    public function render()
    {
        return $this->view([
            'model' => Company::class,
            'columns' => [
                'no' => '#',
                'name' => 'Company',
                'status' => 'Status',
                'users' => 'Users',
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
                'status' => 'components.admin.company.status',
                'users' => 'components.admin.company.users',
                'actions' => 'components.admin.company.action',
            ],
            'unsortable' => ['actions', 'users'],
            'searchable' => ['name'],
        ]);
    }
};
?>

<div>
    <main class="flex-1 overflow-y-auto px-4 sm:px-6 py-6 space-y-6">
        <div class="flex items-start justify-between gap-4">
            <div>
                <h1 class="font-display text-2xl font-medium tracking-tight text-ink">Companies</h1>
                <p class="mt-1 text-sm text-mist">Manage tenants — each company has isolated users and roles</p>
            </div>
            @can('companies.create')
                <a href="{{ route('admin.companies.create') }}" wire:navigate
                    class="inline-flex shrink-0 items-center gap-2 rounded-lg bg-amber px-4 py-2.5 text-sm font-semibold text-on-amber hover:brightness-95 transition">
                    <i class="fa-solid fa-plus text-xs"></i>
                    New company
                </a>
            @endcan
        </div>

        @include('components.messages')

        <livewire:livewire-datatable
            :model="$model"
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
            ]"/>
    </main>
</div>
