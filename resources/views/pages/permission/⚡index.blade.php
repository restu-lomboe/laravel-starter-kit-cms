<?php

use App\Models\Company;
use App\Models\Permission;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithFileUploads;
use PhpOffice\PhpSpreadsheet\IOFactory;

new class extends Component {
    use WithFileUploads;

    public bool $showImportModal = false;
    public $importFile = null;
    public ?array $importResult = null;

    public function delete(int $id): void
    {
        abort_unless(auth()->user()->can('permission.delete'), 403);
        $user = auth()->user();

        $permission = Permission::findOrFail($id);

        // Tenant isolation: can only delete own company's permission (but only superadmin can actually delete global)
        if (!$user->isSuperAdmin() && $permission->company_id !== $user->company_id) {
            abort(403, 'You cannot delete this permission.');
        }
        if ($permission->company_id === null && !$user->isSuperAdmin()) {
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

    public function openImportModal(): void
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);

        $this->reset(['importFile', 'importResult']);
        $this->resetValidation();
        $this->showImportModal = true;
    }

    public function closeImportModal(): void
    {
        $this->reset(['importFile', 'importResult']);
        $this->resetValidation();
        $this->showImportModal = false;
    }

    public function closeAndRefresh(): void
    {
        $this->showImportModal = false;
        $this->redirectRoute('admin.permission.index');
    }

    public function processImport(): void
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);

        $this->resetValidation('importFile');
        $this->importResult = null;

        $this->validate([
            'importFile' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:2048'],
        ]);

        $rows = IOFactory::load($this->importFile->getRealPath())
            ->getActiveSheet()
            ->toArray(null, true, true, false);

        if (empty($rows) || count($rows) < 2) {
            $this->addError('importFile', 'The file is empty. Download the template and fill at least one row.');
            return;
        }

        $headings = array_map(fn($value) => strtolower(trim((string) $value)), $rows[0]);

        if (!in_array('name', $headings, true)) {
            $this->addError('importFile', 'Missing required column: name. Please use the provided template.');
            return;
        }

        $columnIndex = array_flip($headings);
        $guards = array_keys(config('auth.guards'));
        $levels = ['page', 'feature', 'create', 'read', 'update', 'delete'];

        $created = 0;
        $skipped = [];
        $failed = [];
        $seenInFile = [];

        for ($i = 1; $i < count($rows); $i++) {
            $excelRow = $i + 1;
            $row = $rows[$i];

            $get = fn(string $column) => isset($columnIndex[$column]) ? trim((string) ($row[$columnIndex[$column]] ?? '')) : '';

            $name = $get('name');
            $description = $get('description');
            $page = $get('page');
            $feature = $get('feature');
            $level = $get('level');
            $guard = $get('guard_name') !== '' ? $get('guard_name') : 'web';

            if ($name === '' && $description === '' && $page === '' && $feature === '' && $level === '' && $get('guard_name') === '') {
                continue;
            }

            $validator = \Validator::make(
                ['name' => $name, 'description' => $description ?: null, 'page' => $page ?: null, 'feature' => $feature ?: null, 'level' => $level !== '' ? $level : null, 'guard_name' => $guard],
                [
                    'name' => ['required', 'string', 'max:255', 'regex:/^[a-zA-Z0-9_.-]+$/'],
                    'description' => ['nullable', 'string', 'max:255'],
                    'page' => ['nullable', 'string', 'max:255'],
                    'feature' => ['nullable', 'string', 'max:255'],
                    'level' => ['nullable', 'string', Rule::in($levels)],
                    'guard_name' => ['required', 'string', Rule::in($guards)],
                ],
            );

            if ($validator->fails()) {
                $failed[] = ['row' => $excelRow, 'name' => $name !== '' ? $name : '—', 'reason' => implode(' ', $validator->errors()->all())];
                continue;
            }

            $dedupeKey = $guard . '|' . $name;

            if (isset($seenInFile[$dedupeKey])) {
                $skipped[] = ['row' => $excelRow, 'name' => $name, 'reason' => 'Duplicate name within the file (first seen on row ' . $seenInFile[$dedupeKey] . ').'];
                continue;
            }

            $seenInFile[$dedupeKey] = $excelRow;

            if (Permission::where('name', $name)->where('guard_name', $guard)->whereNull('company_id')->exists()) {
                $skipped[] = ['row' => $excelRow, 'name' => $name, 'reason' => 'Permission already exists.'];
                continue;
            }

            try {
                \DB::transaction(function () use ($name, $description, $page, $feature, $level, $guard) {
                    $permission = Permission::create([
                        'name' => $name,
                        'description' => $description !== '' ? $description : null,
                        'page' => $page !== '' ? $page : null,
                        'feature' => $feature !== '' ? $feature : null,
                        'level' => $level !== '' ? $level : null,
                        'guard_name' => $guard,
                        'company_id' => null,
                    ]);

                    foreach (Company::pluck('id') as $companyId) {
                        Permission::firstOrCreate(
                            ['name' => $permission->name, 'guard_name' => $permission->guard_name, 'company_id' => $companyId],
                            [
                                'description' => $permission->description,
                                'page' => $permission->page,
                                'feature' => $permission->feature,
                                'level' => $permission->level,
                            ],
                        );
                    }
                });

                $created++;
            } catch (\Throwable $th) {
                $failed[] = ['row' => $excelRow, 'name' => $name, 'reason' => $th->getMessage()];
            }
        }

        $this->importResult = [
            'created' => $created,
            'skipped' => $skipped,
            'failed' => $failed,
        ];

        $this->reset('importFile');

        session()->flash('success', "Import finished: {$created} created, " . count($skipped) . ' skipped, ' . count($failed) . ' failed.');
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
                    'format' => 'd M Y h:i A', // Any PHP date format string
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
            <div class="flex shrink-0 items-center gap-2">
                @if (auth()->user()->isSuperAdmin())
                    <button type="button" wire:click="openImportModal" wire:loading.attr="disabled"
                        class="inline-flex items-center gap-2 rounded-lg border border-line bg-surface px-4 py-2.5 text-sm font-medium text-ink hover:border-amber hover:text-amber-deep transition disabled:opacity-50 disabled:cursor-wait">
                        <i class="fa-solid fa-file-import text-xs"></i>
                        Import excel
                    </button>
                @endif
                @can('permission.create')
                    <a href="{{ route('admin.permission.create') }}" wire:navigate
                        class="inline-flex items-center gap-2 rounded-lg bg-amber px-4 py-2.5 text-sm font-semibold text-on-amber hover:brightness-95 transition">
                        <i class="fa-solid fa-plus text-xs"></i>
                        New permission
                    </a>
                @endcan
            </div>
        </div>

        @include('components.messages')

        <livewire:livewire-datatable :model="$model" :scope="$scope" :columns="$columns" :searchable="$searchable"
            :customColumns="$customColumns" :unsortable="$unsortable" :formatters="$formatters" :formatterOptions="$formatterOptions" :theme="[
                'search_wrapper' =>
                    'pb-4 px-3 pt-3 flex flex-col sm:flex-row items-center justify-between gap-4 dark:bg-surface bg-white',
                'table_wrapper' =>
                    'overflow-x-auto border border-gray-200 dark:border-gray-700 shadow dark:bg-surface bg-white',
                'filter_panel' =>
                    'transition duration-300 ease-in-out p-4 border-r border-gray-200 dark:border-gray-700 dark:bg-surface bg-white',
                'pagination_wrapper' => 'p-4 bg-white dark:bg-surface',
                'td_description' => 'w-50 !whitespace-normal flex flex-row items-center gap-2 flex-shrink break-words',
            ]" />
    </main>

    <div wire:show="showImportModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="absolute inset-0 bg-black/90" wire:click="closeImportModal"></div>

        <div wire:transition class="relative w-full max-w-2xl rounded-xl border border-line bg-card shadow-xl">
            <div class="flex items-start justify-between gap-4 border-b border-line px-5 py-4">
                <div>
                    <h2 class="font-display text-lg font-medium tracking-tight text-ink">Import permissions from
                        excel</h2>
                    <p class="mt-0.5 text-xs text-mist">Upload a filled template. Existing permissions are skipped
                        and reported.</p>
                </div>
                <button type="button" wire:click="closeImportModal" aria-label="Close"
                    class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-line text-mist hover:text-ink hover:border-mist transition">
                    <i class="fa-solid fa-xmark text-xs"></i>
                </button>
            </div>

            <div class="space-y-4 px-5 py-5">
                <a href="{{ route('admin.permission.template') }}"
                    class="flex items-center justify-between gap-3 rounded-xl border border-dashed border-line bg-surface px-4 py-3 hover:border-amber transition">
                    <span class="flex min-w-0 items-center gap-3">
                        <span
                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber/10 text-amber-deep">
                            <i class="fa-solid fa-file-excel text-sm"></i>
                        </span>
                        <span class="min-w-0">
                            <span class="block text-sm font-medium text-ink">Download template excel</span>
                            <span class="block truncate text-xs text-mist">Columns: name, description, page,
                                feature, level, guard_name + example rows</span>
                        </span>
                    </span>
                    <i class="fa-solid fa-download shrink-0 text-xs text-amber-deep"></i>
                </a>

                <div>
                    <label for="import-file" class="block text-xs font-medium text-mist mb-1.5">Upload filled
                        file</label>
                    <input id="import-file" type="file" wire:model="importFile" accept=".xlsx,.xls,.csv"
                        class="block w-full cursor-pointer rounded-lg border border-line bg-surface px-3 py-2 text-sm text-ink file:mr-3 file:rounded-md file:border-0 file:bg-amber file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-on-amber hover:file:brightness-95" />
                    <p class="mt-1.5 text-[11px] text-mist">Accepted: .xlsx, .xls, .csv — max 2 MB. First row must
                        be the column headings.</p>
                    <div wire:loading wire:target="importFile" class="mt-1.5 text-xs text-mist">
                        <i class="fa-solid fa-spinner fa-spin text-[10px]"></i>
                        Uploading…
                    </div>
                    @error('importFile')
                        <p class="mt-1.5 text-xs flex items-center gap-1" style="color:#ef4444;">
                            <i class="fa-solid fa-circle-exclamation text-[10px]"></i>
                            {{ $message }}
                        </p>
                    @enderror
                    @if ($importFile)
                        <p class="mt-1.5 text-xs text-mist font-mono">Selected:
                            {{ $importFile->getClientOriginalName() }}</p>
                    @endif
                </div>

                @if ($importResult)
                    <div class="rounded-xl border border-line bg-surface p-4">
                        <div class="flex flex-wrap items-center gap-2 text-xs font-mono">
                            <span
                                class="inline-flex items-center gap-1.5 rounded-full bg-emerald-500/10 px-2.5 py-1 text-emerald-600">
                                <i class="fa-solid fa-check text-[10px]"></i>
                                {{ $importResult['created'] }} created
                            </span>
                            <span
                                class="inline-flex items-center gap-1.5 rounded-full bg-amber/10 px-2.5 py-1 text-amber-deep">
                                <i class="fa-solid fa-forward text-[10px]"></i>
                                {{ count($importResult['skipped']) }} skipped
                            </span>
                            <span
                                class="inline-flex items-center gap-1.5 rounded-full bg-red-500/10 px-2.5 py-1 text-red-500">
                                <i class="fa-solid fa-triangle-exclamation text-[10px]"></i>
                                {{ count($importResult['failed']) }} failed
                            </span>
                        </div>

                        @if (!empty($importResult['skipped']) || !empty($importResult['failed']))
                            <div class="mt-3 max-h-44 space-y-1.5 overflow-y-auto text-xs">
                                @foreach ($importResult['skipped'] as $row)
                                    <p class="rounded-lg border border-line px-3 py-1.5 text-mist">
                                        <span class="font-mono text-ink">Row {{ $row['row'] }}</span>
                                        <span class="font-mono">{{ $row['name'] }}</span>
                                        — skipped: {{ $row['reason'] }}
                                    </p>
                                @endforeach
                                @foreach ($importResult['failed'] as $row)
                                    <p
                                        class="rounded-lg border border-red-200 bg-red-50 px-3 py-1.5 text-red-600 dark:border-red-900 dark:bg-red-950/40">
                                        <span class="font-mono">Row {{ $row['row'] }}</span>
                                        <span class="font-mono">{{ $row['name'] }}</span>
                                        — {{ $row['reason'] }}
                                    </p>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endif
            </div>

            <div class="flex items-center justify-end gap-2 border-t border-line px-5 py-4">
                @if ($importResult)
                    <button type="button" wire:click="openImportModal"
                        class="rounded-lg border border-line bg-surface px-4 py-2.5 text-sm font-medium text-ink hover:border-mist transition">
                        Import another file
                    </button>
                    <button type="button" wire:click="closeAndRefresh"
                        class="rounded-lg bg-amber px-4 py-2.5 text-sm font-semibold text-on-amber hover:brightness-95 transition">
                        Done &amp; refresh
                    </button>
                @else
                    <button type="button" wire:click="closeImportModal"
                        class="rounded-lg border border-line bg-surface px-4 py-2.5 text-sm font-medium text-ink hover:border-mist transition">
                        Cancel
                    </button>
                    <button type="button" wire:click="processImport" wire:loading.attr="disabled"
                        @if (!$importFile) disabled @endif
                        class="inline-flex items-center gap-2 rounded-lg bg-amber px-4 py-2.5 text-sm font-semibold text-on-amber hover:brightness-95 transition disabled:opacity-50 disabled:cursor-not-allowed">
                        <span wire:loading.remove wire:target="processImport">
                            <i class="fa-solid fa-file-import text-xs"></i>
                            Import
                        </span>
                        <span wire:loading wire:target="processImport">
                            <i class="fa-solid fa-spinner fa-spin text-xs"></i>
                            Importing…
                        </span>
                    </button>
                @endif
            </div>
        </div>
    </div>
</div>
