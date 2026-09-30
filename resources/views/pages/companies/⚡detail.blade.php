<?php

use App\Models\Company;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component {
    public Company $company;

    public function mount($id): void
    {
        $this->company = Company::withCount('users')
            ->with(['users.roles'])
            ->findOrFail($id);

        // Tenant isolation: non-superadmin can only view own company
        $user = auth()->user();
        if (!$user->isSuperAdmin() && $user->company_id !== $this->company->id) {
            abort(403, 'You cannot view other companies.');
        }
    }

    #[Computed]
    public function tenantUsers()
    {
        return $this->company->users()->with('roles')->orderBy('name')->get();
    }
};
?>

<div>
    <main class="flex-1 overflow-y-auto px-4 sm:px-6 py-6 space-y-6">
        <div class="w-full">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h1 class="font-display text-2xl font-medium tracking-tight text-ink">Company detail</h1>
                    <p class="mt-1 text-sm text-mist">{{ $company->name }} — {{ $company->slug }}</p>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    @if (auth()->user()->isSuperAdmin() || auth()->user()->can('companies.update'))
                        <a href="{{ route('admin.companies.update', $company->id) }}" wire:navigate
                            class="inline-flex items-center gap-2 rounded-lg border border-line bg-surface px-4 py-2.5 text-sm font-medium text-ink hover:border-mist transition">
                            <i class="fa-solid fa-pen text-xs"></i>
                            Edit
                        </a>
                    @endif
                    <a href="{{ route('admin.companies.index') }}" wire:navigate
                        class="inline-flex items-center gap-2 rounded-lg border border-line bg-surface px-4 py-2.5 text-sm font-medium text-ink hover:border-mist transition">
                        <i class="fa-solid fa-arrow-left text-xs"></i>
                        Back
                    </a>
                </div>
            </div>

            <div class="mt-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="rounded-xl border border-line bg-card p-5"
                    style="box-shadow: 0 8px 24px -12px var(--card-shadow);">
                    <p class="text-xs font-medium text-mist flex items-center gap-2"><span
                            class="flex size-7 items-center justify-center rounded-lg bg-surface-2 text-amber-deep shrink-0"><i
                                class="fa-solid fa-building text-xs"></i></span> Company</p>
                    <p class="mt-3 font-medium text-ink">{{ $company->name }}</p>
                    <p class="text-xs text-mist font-mono">{{ $company->slug }}</p>
                </div>
                <div class="rounded-xl border border-line bg-card p-5"
                    style="box-shadow: 0 8px 24px -12px var(--card-shadow);">
                    <p class="text-xs font-medium text-mist flex items-center gap-2"><span
                            class="flex size-7 items-center justify-center rounded-lg bg-surface-2 text-amber-deep shrink-0"><i
                                class="fa-solid fa-envelope text-xs"></i></span> Contact</p>
                    <p class="mt-3 text-sm text-ink">{{ $company->email ?? '-' }}</p>
                    <p class="text-xs text-mist">{{ $company->phone ?? '-' }}</p>
                </div>
                <div class="rounded-xl border border-line bg-card p-5"
                    style="box-shadow: 0 8px 24px -12px var(--card-shadow);">
                    <p class="text-xs font-medium text-mist flex items-center gap-2"><span
                            class="flex size-7 items-center justify-center rounded-lg bg-surface-2 text-amber-deep shrink-0"><i
                                class="fa-solid fa-users text-xs"></i></span> Users</p>
                    <p class="mt-3 font-display text-2xl text-ink">{{ $company->users_count }}</p>
                </div>
                <div class="rounded-xl border border-line bg-card p-5"
                    style="box-shadow: 0 8px 24px -12px var(--card-shadow);">
                    <p class="text-xs font-medium text-mist flex items-center gap-2"><span
                            class="flex size-7 items-center justify-center rounded-lg bg-surface-2 text-amber-deep shrink-0"><i
                                class="fa-solid fa-circle-info text-xs"></i></span> Status</p>
                    <p class="mt-3">
                        @if ($company->status === 'active')
                            <span
                                class="inline-flex rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700 border border-emerald-200">active</span>
                        @else
                            <span
                                class="inline-flex rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-600 border border-line">inactive</span>
                        @endif
                    </p>
                    <p class="text-xs text-mist mt-1">{{ $company->created_at->format('d M Y H:i') }}</p>
                </div>
            </div>

            <div class="my-6 rounded-xl border border-line bg-card overflow-hidden"
                style="box-shadow: 0 8px 24px -12px var(--card-shadow);">
                <div class="px-5 py-4 border-b border-line flex items-center justify-between">
                    <p class="text-sm font-medium text-ink">Users in this company</p>
                    <span
                        class="text-xs rounded-full bg-surface-2 px-2.5 py-1 text-mist">{{ $this->tenantUsers->count() }}</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="text-left text-xs text-mist border-b border-line">
                                <th class="font-normal px-5 py-2.5">Name</th>
                                <th class="font-normal px-5 py-2.5">Email</th>
                                <th class="font-normal px-5 py-2.5">Roles</th>
                                <th class="font-normal px-5 py-2.5">Created</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @forelse ($this->tenantUsers as $u)
                                <tr class="hover:bg-surface transition">
                                    <td class="px-5 py-3 font-medium text-ink">{{ $u->name }}</td>
                                    <td class="px-5 py-3 text-mist">{{ $u->email }}</td>
                                    <td class="px-5 py-3">
                                        <div class="flex flex-wrap gap-1">
                                            @forelse ($u->roles as $r)
                                                <span
                                                    class="rounded-full bg-surface-2 px-2 py-0.5 text-xs text-mist border border-line">{{ $r->name }}</span>
                                            @empty
                                                <span class="text-xs text-mist">-</span>
                                            @endforelse
                                        </div>
                                    </td>
                                    <td class="px-5 py-3 text-xs text-mist">{{ $u->created_at->format('d M Y') }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-5 py-10 text-center text-sm text-mist">No users yet
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            @if ($company->address || $company->city || $company->country)
                <div class="rounded-xl border border-line bg-card p-5"
                    style="box-shadow: 0 8px 24px -12px var(--card-shadow);">
                    <p class="text-xs font-medium text-mist mb-2">Address</p>
                    <p class="text-sm text-ink">
                        {{ collect([$company->address, $company->city, $company->country])->filter()->join(', ') ?:'-' }}
                    </p>
                    @if ($company->description)
                        <p class="text-sm text-mist mt-2">{{ $company->description }}</p>
                    @endif
                </div>
            @endif
        </div>
    </main>
</div>
