<?php

use Livewire\Component;

new class extends Component {
    //
};
?>

<div>
    <!-- content -->
    <main class="flex-1 overflow-y-auto px-4 sm:px-6 py-6 space-y-6">

        <div>
            <h1 class="font-display text-2xl font-medium tracking-tight text-ink">Setup Master Data</h1>
            <p class="mt-1 text-sm text-mist">Manage your master data efficiently.</p>
        </div>
        <div class="mx-auto max-w-6xl rounded-xl border border-line bg-card overflow-hidden"
            style="box-shadow: 0 8px 24px -12px var(--card-shadow, rgba(0,0,0,.06));">

            <!-- search -->
            <div class="p-5 border-b border-line flex items-center justify-between gap-4">
                <div class="relative max-w-sm">
                    <i
                        class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-mist text-xs"></i>
                    <input type="text" id="master-data-search"
                        wire:input.live.debounce.200ms="$js.filterMasterData($event.target.value)"
                        placeholder="Search master data…"
                        class="w-full rounded-lg border border-line bg-surface pl-9 pr-3 py-2 text-sm text-ink placeholder-mist/60 outline-none focus:border-amber focus:ring-1 focus:ring-amber transition" />
                </div>

                <div class="inline-flex items-center gap-1 rounded-lg border border-line p-1 shrink-0">
                    <button type="button" wire:click="$js.setMasterDataView('grid')" id="view-btn-grid"
                        aria-label="Grid view"
                        class="view-toggle-btn flex h-7 w-7 items-center justify-center rounded-md text-xs bg-amber text-on-amber transition">
                        <i class="fa-solid fa-grip"></i>
                    </button>
                    <button type="button" wire:click="$js.setMasterDataView('list')" id="view-btn-list"
                        aria-label="List view"
                        class="view-toggle-btn flex h-7 w-7 items-center justify-center rounded-md text-xs text-mist hover:text-ink transition">
                        <i class="fa-solid fa-list"></i>
                    </button>
                </div>
            </div>

            <div class="p-6 sm:p-8 space-y-9">

                <!-- ================= MASTER DATA ================= -->
                <section data-md-section>
                    <div class="flex items-baseline justify-between mb-4">
                        <h2 class="text-sm font-semibold text-ink">Master data</h2>
                        <span class="text-xs text-mist">11 items</span>
                    </div>
                    <div data-md-grid class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">

                        <a href="#" data-md-item
                            class="group flex items-center gap-3 rounded-lg border border-line p-3 hover:border-amber hover:bg-surface-2 transition">
                            <span
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber/10 text-amber-deep"><i
                                    class="fa-solid fa-sitemap"></i></span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-medium text-ink" data-md-label>Department</span>
                                <span class="block text-xs text-mist truncate">Org units and reporting lines</span>
                            </span>
                            <i
                                class="fa-solid fa-chevron-right text-xs text-mist group-hover:text-amber-deep group-hover:translate-x-0.5 transition-transform shrink-0"></i>
                        </a>

                        <a href="#" data-md-item
                            class="group flex items-center gap-3 rounded-lg border border-line p-3 hover:border-amber hover:bg-surface-2 transition">
                            <span
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber/10 text-amber-deep"><i
                                    class="fa-solid fa-address-book"></i></span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-medium text-ink" data-md-label>Customer</span>
                                <span class="block text-xs text-mist truncate">Client accounts and contacts</span>
                            </span>
                            <i
                                class="fa-solid fa-chevron-right text-xs text-mist group-hover:text-amber-deep group-hover:translate-x-0.5 transition-transform shrink-0"></i>
                        </a>

                        <a href="#" data-md-item
                            class="group flex items-center gap-3 rounded-lg border border-line p-3 hover:border-amber hover:bg-surface-2 transition">
                            <span
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber/10 text-amber-deep"><i
                                    class="fa-solid fa-tags"></i></span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-medium text-ink" data-md-label>Customer segment</span>
                                <span class="block text-xs text-mist truncate">Group customers by tier or
                                    industry</span>
                            </span>
                            <i
                                class="fa-solid fa-chevron-right text-xs text-mist group-hover:text-amber-deep group-hover:translate-x-0.5 transition-transform shrink-0"></i>
                        </a>

                        <a href="#" data-md-item
                            class="group flex items-center gap-3 rounded-lg border border-line p-3 hover:border-amber hover:bg-surface-2 transition">
                            <span
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber/10 text-amber-deep"><i
                                    class="fa-solid fa-truck-field"></i></span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-medium text-ink" data-md-label>Vendor</span>
                                <span class="block text-xs text-mist truncate">Suppliers and service providers</span>
                            </span>
                            <i
                                class="fa-solid fa-chevron-right text-xs text-mist group-hover:text-amber-deep group-hover:translate-x-0.5 transition-transform shrink-0"></i>
                        </a>

                        <a href="#" data-md-item
                            class="group flex items-center gap-3 rounded-lg border border-line p-3 hover:border-amber hover:bg-surface-2 transition">
                            <span
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber/10 text-amber-deep"><i
                                    class="fa-solid fa-diagram-project"></i></span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-medium text-ink" data-md-label>Project</span>
                                <span class="block text-xs text-mist truncate">Track work across teams</span>
                            </span>
                            <i
                                class="fa-solid fa-chevron-right text-xs text-mist group-hover:text-amber-deep group-hover:translate-x-0.5 transition-transform shrink-0"></i>
                        </a>

                        <a href="#" data-md-item
                            class="group flex items-center gap-3 rounded-lg border border-line p-3 hover:border-amber hover:bg-surface-2 transition">
                            <span
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber/10 text-amber-deep"><i
                                    class="fa-solid fa-layer-group"></i></span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-medium text-ink" data-md-label>Project type</span>
                                <span class="block text-xs text-mist truncate">Categories used to classify
                                    projects</span>
                            </span>
                            <i
                                class="fa-solid fa-chevron-right text-xs text-mist group-hover:text-amber-deep group-hover:translate-x-0.5 transition-transform shrink-0"></i>
                        </a>

                        <a href="#" data-md-item
                            class="group flex items-center gap-3 rounded-lg border border-line p-3 hover:border-amber hover:bg-surface-2 transition">
                            <span
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber/10 text-amber-deep"><i
                                    class="fa-solid fa-chart-pie"></i></span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-medium text-ink" data-md-label>Profit center</span>
                                <span class="block text-xs text-mist truncate">Cost and revenue tracking units</span>
                            </span>
                            <i
                                class="fa-solid fa-chevron-right text-xs text-mist group-hover:text-amber-deep group-hover:translate-x-0.5 transition-transform shrink-0"></i>
                        </a>

                        <a href="#" data-md-item
                            class="group flex items-center gap-3 rounded-lg border border-line p-3 hover:border-amber hover:bg-surface-2 transition">
                            <span
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber/10 text-amber-deep"><i
                                    class="fa-solid fa-file-lines"></i></span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-medium text-ink" data-md-label>Job</span>
                                <span class="block text-xs text-mist truncate">Job codes tied to pay grades</span>
                            </span>
                            <i
                                class="fa-solid fa-chevron-right text-xs text-mist group-hover:text-amber-deep group-hover:translate-x-0.5 transition-transform shrink-0"></i>
                        </a>

                        <a href="#" data-md-item
                            class="group flex items-center gap-3 rounded-lg border border-line p-3 hover:border-amber hover:bg-surface-2 transition">
                            <span
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber/10 text-amber-deep"><i
                                    class="fa-solid fa-briefcase"></i></span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-medium text-ink" data-md-label>Position</span>
                                <span class="block text-xs text-mist truncate">Roles within a department</span>
                            </span>
                            <i
                                class="fa-solid fa-chevron-right text-xs text-mist group-hover:text-amber-deep group-hover:translate-x-0.5 transition-transform shrink-0"></i>
                        </a>

                        <a href="#" data-md-item
                            class="group flex items-center gap-3 rounded-lg border border-line p-3 hover:border-amber hover:bg-surface-2 transition">
                            <span
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber/10 text-amber-deep"><i
                                    class="fa-solid fa-clock"></i></span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-medium text-ink" data-md-label>Employment type</span>
                                <span class="block text-xs text-mist truncate">Full-time, contract, or intern</span>
                            </span>
                            <i
                                class="fa-solid fa-chevron-right text-xs text-mist group-hover:text-amber-deep group-hover:translate-x-0.5 transition-transform shrink-0"></i>
                        </a>

                        <a href="#" data-md-item
                            class="group flex items-center gap-3 rounded-lg border border-line p-3 hover:border-amber hover:bg-surface-2 transition">
                            <span
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber/10 text-amber-deep"><i
                                    class="fa-solid fa-location-dot"></i></span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-medium text-ink" data-md-label>Work location</span>
                                <span class="block text-xs text-mist truncate">Offices and remote sites</span>
                            </span>
                            <i
                                class="fa-solid fa-chevron-right text-xs text-mist group-hover:text-amber-deep group-hover:translate-x-0.5 transition-transform shrink-0"></i>
                        </a>
                    </div>
                </section>

                <!-- ================= COMPETENCY ================= -->
                <section data-md-section class="border-t border-line pt-9">
                    <div class="flex items-baseline justify-between mb-4">
                        <h2 class="text-sm font-semibold text-ink">Competency</h2>
                        <span class="text-xs text-mist">6 items</span>
                    </div>
                    <div data-md-grid class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">

                        <a href="#" data-md-item
                            class="group flex items-center gap-3 rounded-lg border border-line p-3 hover:border-amber hover:bg-surface-2 transition">
                            <span
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber/10 text-amber-deep"><i
                                    class="fa-solid fa-graduation-cap"></i></span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-medium text-ink" data-md-label>Education level</span>
                                <span class="block text-xs text-mist truncate">Minimum qualification per role</span>
                            </span>
                            <i
                                class="fa-solid fa-chevron-right text-xs text-mist group-hover:text-amber-deep group-hover:translate-x-0.5 transition-transform shrink-0"></i>
                        </a>

                        <a href="#" data-md-item
                            class="group flex items-center gap-3 rounded-lg border border-line p-3 hover:border-amber hover:bg-surface-2 transition">
                            <span
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber/10 text-amber-deep"><i
                                    class="fa-solid fa-folder-tree"></i></span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-medium text-ink" data-md-label>Certificate
                                    classification</span>
                                <span class="block text-xs text-mist truncate">Group certifications by category</span>
                            </span>
                            <i
                                class="fa-solid fa-chevron-right text-xs text-mist group-hover:text-amber-deep group-hover:translate-x-0.5 transition-transform shrink-0"></i>
                        </a>

                        <a href="#" data-md-item
                            class="group flex items-center gap-3 rounded-lg border border-line p-3 hover:border-amber hover:bg-surface-2 transition">
                            <span
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber/10 text-amber-deep"><i
                                    class="fa-solid fa-certificate"></i></span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-medium text-ink" data-md-label>Certificate type</span>
                                <span class="block text-xs text-mist truncate">Specific certifications employees can
                                    hold</span>
                            </span>
                            <i
                                class="fa-solid fa-chevron-right text-xs text-mist group-hover:text-amber-deep group-hover:translate-x-0.5 transition-transform shrink-0"></i>
                        </a>

                        <a href="#" data-md-item
                            class="group flex items-center gap-3 rounded-lg border border-line p-3 hover:border-amber hover:bg-surface-2 transition">
                            <span
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber/10 text-amber-deep"><i
                                    class="fa-solid fa-list-check"></i></span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-medium text-ink" data-md-label>Job
                                    responsibility</span>
                                <span class="block text-xs text-mist truncate">Duties tied to a position</span>
                            </span>
                            <i
                                class="fa-solid fa-chevron-right text-xs text-mist group-hover:text-amber-deep group-hover:translate-x-0.5 transition-transform shrink-0"></i>
                        </a>

                        <a href="#" data-md-item
                            class="group flex items-center gap-3 rounded-lg border border-line p-3 hover:border-amber hover:bg-surface-2 transition">
                            <span
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber/10 text-amber-deep"><i
                                    class="fa-solid fa-star"></i></span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-medium text-ink" data-md-label>Job skill</span>
                                <span class="block text-xs text-mist truncate">Skills required for a role</span>
                            </span>
                            <i
                                class="fa-solid fa-chevron-right text-xs text-mist group-hover:text-amber-deep group-hover:translate-x-0.5 transition-transform shrink-0"></i>
                        </a>

                        <a href="#" data-md-item
                            class="group flex items-center gap-3 rounded-lg border border-line p-3 hover:border-amber hover:bg-surface-2 transition">
                            <span
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber/10 text-amber-deep"><i
                                    class="fa-solid fa-square-check"></i></span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-medium text-ink" data-md-label>Job task</span>
                                <span class="block text-xs text-mist truncate">Task checklist for a position</span>
                            </span>
                            <i
                                class="fa-solid fa-chevron-right text-xs text-mist group-hover:text-amber-deep group-hover:translate-x-0.5 transition-transform shrink-0"></i>
                        </a>
                    </div>
                </section>

                <!-- ================= LEAVE ================= -->
                <section data-md-section class="border-t border-line pt-9">
                    <div class="flex items-baseline justify-between mb-4">
                        <h2 class="text-sm font-semibold text-ink">Leave</h2>
                        <span class="text-xs text-mist">2 items</span>
                    </div>
                    <div data-md-grid class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">

                        <a href="#" data-md-item
                            class="group flex items-center gap-3 rounded-lg border border-line p-3 hover:border-amber hover:bg-surface-2 transition">
                            <span
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber/10 text-amber-deep"><i
                                    class="fa-solid fa-calendar-days"></i></span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-medium text-ink" data-md-label>Leave type</span>
                                <span class="block text-xs text-mist truncate">Annual, sick, and other
                                    categories</span>
                            </span>
                            <i
                                class="fa-solid fa-chevron-right text-xs text-mist group-hover:text-amber-deep group-hover:translate-x-0.5 transition-transform shrink-0"></i>
                        </a>

                        <a href="#" data-md-item
                            class="group flex items-center gap-3 rounded-lg border border-line p-3 hover:border-amber hover:bg-surface-2 transition">
                            <span
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber/10 text-amber-deep"><i
                                    class="fa-solid fa-sliders"></i></span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-medium text-ink" data-md-label>Leave setting</span>
                                <span class="block text-xs text-mist truncate">Accrual rules and approval flow</span>
                            </span>
                            <i
                                class="fa-solid fa-chevron-right text-xs text-mist group-hover:text-amber-deep group-hover:translate-x-0.5 transition-transform shrink-0"></i>
                        </a>
                    </div>
                </section>

            </div>
        </div>
    </main>
</div>

<script>
    this.$js.filterMasterData = (query) => {
        // check if query not null
        if (query != null) {
            var q = query.trim().toLowerCase();
            document.querySelectorAll('[data-md-section]').forEach(function(section) {
                var visibleCount = 0;
                section.querySelectorAll('[data-md-item]').forEach(function(item) {
                    var label = item.querySelector('[data-md-label]').textContent.toLowerCase();
                    var match = label.includes(q);
                    item.classList.toggle('hidden', !match);
                    if (match) visibleCount++;
                });
                section.classList.toggle('hidden', visibleCount === 0);
            });
        }
    }

    // Fungsi untuk mengubah tampilan grid/list
    this.$js.setMasterDataView = (view) => {
        document.querySelectorAll('[data-md-grid]').forEach(function(el) {
            el.classList.toggle('sm:grid-cols-2', view === 'grid');
            el.classList.toggle('lg:grid-cols-3', view === 'grid');
        });

        document.getElementById('view-btn-grid').classList.toggle('bg-amber', view === 'grid');
        document.getElementById('view-btn-grid').classList.toggle('text-on-amber', view === 'grid');
        document.getElementById('view-btn-grid').classList.toggle('text-mist', view !== 'grid');

        document.getElementById('view-btn-list').classList.toggle('bg-amber', view === 'list');
        document.getElementById('view-btn-list').classList.toggle('text-on-amber', view === 'list');
        document.getElementById('view-btn-list').classList.toggle('text-mist', view !== 'list');

        try {
            localStorage.setItem('anchor-hr-md-view', view);
        } catch (e) {}
    };

    // Inisialisasi otomatis saat komponen pertama kali dimuat
    setTimeout(() => {
        this.$js.setMasterDataView(localStorage.getItem('anchor-hr-md-view') || 'grid');
    }, 100);
</script>
