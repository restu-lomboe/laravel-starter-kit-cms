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
            <p class="mt-1 text-sm text-mist">Manage inspection master data for equipment, methods, numbering, and units.</p>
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

                <!-- ================= EQUIPMENT ================= -->
                <section data-md-section>
                    <div class="flex items-baseline justify-between mb-4">
                        <h2 class="text-sm font-semibold text-ink">Equipment</h2>
                        <span class="text-xs text-mist">7 items</span>
                    </div>
                    <div data-md-grid class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">

                        <a href="#" data-md-item
                            class="group flex items-center gap-3 rounded-lg border border-line p-3 hover:border-amber hover:bg-surface-2 transition">
                            <span
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber/10 text-amber-deep"><i
                                    class="fa-solid fa-layer-group"></i></span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-medium text-ink" data-md-label>Equipment Category</span>
                                <span class="block text-xs text-mist truncate">Group equipment by class and function</span>
                            </span>
                            <i
                                class="fa-solid fa-chevron-right text-xs text-mist group-hover:text-amber-deep group-hover:translate-x-0.5 transition-transform shrink-0"></i>
                        </a>

                        <a href="#" data-md-item
                            class="group flex items-center gap-3 rounded-lg border border-line p-3 hover:border-amber hover:bg-surface-2 transition">
                            <span
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber/10 text-amber-deep"><i
                                    class="fa-solid fa-industry"></i></span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-medium text-ink" data-md-label>Equipment Type</span>
                                <span class="block text-xs text-mist truncate">Vessel, tank, piping, rotating, and more</span>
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
                                <span class="block text-sm font-medium text-ink" data-md-label>Equipment Attribute</span>
                                <span class="block text-xs text-mist truncate">Attributes and specs per equipment</span>
                            </span>
                            <i
                                class="fa-solid fa-chevron-right text-xs text-mist group-hover:text-amber-deep group-hover:translate-x-0.5 transition-transform shrink-0"></i>
                        </a>

                        <a href="#" data-md-item
                            class="group flex items-center gap-3 rounded-lg border border-line p-3 hover:border-amber hover:bg-surface-2 transition">
                            <span
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber/10 text-amber-deep"><i
                                    class="fa-solid fa-droplet"></i></span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-medium text-ink" data-md-label>Equipment Fluid Service</span>
                                <span class="block text-xs text-mist truncate">Process fluid handled by equipment</span>
                            </span>
                            <i
                                class="fa-solid fa-chevron-right text-xs text-mist group-hover:text-amber-deep group-hover:translate-x-0.5 transition-transform shrink-0"></i>
                        </a>

                        <a href="#" data-md-item
                            class="group flex items-center gap-3 rounded-lg border border-line p-3 hover:border-amber hover:bg-surface-2 transition">
                            <span
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber/10 text-amber-deep"><i
                                    class="fa-solid fa-border-all"></i></span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-medium text-ink" data-md-label>Equipment Section</span>
                                <span class="block text-xs text-mist truncate">Inspectable sections of equipment</span>
                            </span>
                            <i
                                class="fa-solid fa-chevron-right text-xs text-mist group-hover:text-amber-deep group-hover:translate-x-0.5 transition-transform shrink-0"></i>
                        </a>

                        <a href="#" data-md-item
                            class="group flex items-center gap-3 rounded-lg border border-line p-3 hover:border-amber hover:bg-surface-2 transition">
                            <span
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber/10 text-amber-deep"><i
                                    class="fa-solid fa-table-list"></i></span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-medium text-ink" data-md-label>Equipment Section Type</span>
                                <span class="block text-xs text-mist truncate">Classify sections by type and role</span>
                            </span>
                            <i
                                class="fa-solid fa-chevron-right text-xs text-mist group-hover:text-amber-deep group-hover:translate-x-0.5 transition-transform shrink-0"></i>
                        </a>

                        <a href="#" data-md-item
                            class="group flex items-center gap-3 rounded-lg border border-line p-3 hover:border-amber hover:bg-surface-2 transition">
                            <span
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber/10 text-amber-deep"><i
                                    class="fa-solid fa-cube"></i></span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-medium text-ink" data-md-label>Equipment Material</span>
                                <span class="block text-xs text-mist truncate">Construction materials and grades</span>
                            </span>
                            <i
                                class="fa-solid fa-chevron-right text-xs text-mist group-hover:text-amber-deep group-hover:translate-x-0.5 transition-transform shrink-0"></i>
                        </a>
                    </div>
                </section>

                <!-- ================= INSPECTION ================= -->
                <section data-md-section class="border-t border-line pt-9">
                    <div class="flex items-baseline justify-between mb-4">
                        <h2 class="text-sm font-semibold text-ink">Inspection</h2>
                        <span class="text-xs text-mist">3 items</span>
                    </div>
                    <div data-md-grid class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">

                        <a href="#" data-md-item
                            class="group flex items-center gap-3 rounded-lg border border-line p-3 hover:border-amber hover:bg-surface-2 transition">
                            <span
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber/10 text-amber-deep"><i
                                    class="fa-solid fa-magnifying-glass"></i></span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-medium text-ink" data-md-label>Inspection Method</span>
                                <span class="block text-xs text-mist truncate">VT, UT, MT, PT, RT, and more</span>
                            </span>
                            <i
                                class="fa-solid fa-chevron-right text-xs text-mist group-hover:text-amber-deep group-hover:translate-x-0.5 transition-transform shrink-0"></i>
                        </a>

                        <a href="#" data-md-item
                            class="group flex items-center gap-3 rounded-lg border border-line p-3 hover:border-amber hover:bg-surface-2 transition">
                            <span
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber/10 text-amber-deep"><i
                                    class="fa-solid fa-book-open"></i></span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-medium text-ink" data-md-label>Inspection Standard</span>
                                <span class="block text-xs text-mist truncate">Codes and standards for inspection</span>
                            </span>
                            <i
                                class="fa-solid fa-chevron-right text-xs text-mist group-hover:text-amber-deep group-hover:translate-x-0.5 transition-transform shrink-0"></i>
                        </a>

                        <a href="#" data-md-item
                            class="group flex items-center gap-3 rounded-lg border border-line p-3 hover:border-amber hover:bg-surface-2 transition">
                            <span
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber/10 text-amber-deep"><i
                                    class="fa-solid fa-database"></i></span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-medium text-ink" data-md-label>OREDA Classification</span>
                                <span class="block text-xs text-mist truncate">Failure data taxonomy per OREDA</span>
                            </span>
                            <i
                                class="fa-solid fa-chevron-right text-xs text-mist group-hover:text-amber-deep group-hover:translate-x-0.5 transition-transform shrink-0"></i>
                        </a>
                    </div>
                </section>

                <!-- ================= NUMBERING & UNITS ================= -->
                <section data-md-section class="border-t border-line pt-9">
                    <div class="flex items-baseline justify-between mb-4">
                        <h2 class="text-sm font-semibold text-ink">Numbering &amp; Units</h2>
                        <span class="text-xs text-mist">4 items</span>
                    </div>
                    <div data-md-grid class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">

                        <a href="#" data-md-item
                            class="group flex items-center gap-3 rounded-lg border border-line p-3 hover:border-amber hover:bg-surface-2 transition">
                            <span
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber/10 text-amber-deep"><i
                                    class="fa-solid fa-hashtag"></i></span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-medium text-ink" data-md-label>No. Series</span>
                                <span class="block text-xs text-mist truncate">Number series for documents</span>
                            </span>
                            <i
                                class="fa-solid fa-chevron-right text-xs text-mist group-hover:text-amber-deep group-hover:translate-x-0.5 transition-transform shrink-0"></i>
                        </a>

                        <a href="#" data-md-item
                            class="group flex items-center gap-3 rounded-lg border border-line p-3 hover:border-amber hover:bg-surface-2 transition">
                            <span
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber/10 text-amber-deep"><i
                                    class="fa-solid fa-list-ol"></i></span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-medium text-ink" data-md-label>No. Series Line</span>
                                <span class="block text-xs text-mist truncate">Lines and ranges per number series</span>
                            </span>
                            <i
                                class="fa-solid fa-chevron-right text-xs text-mist group-hover:text-amber-deep group-hover:translate-x-0.5 transition-transform shrink-0"></i>
                        </a>

                        <a href="#" data-md-item
                            class="group flex items-center gap-3 rounded-lg border border-line p-3 hover:border-amber hover:bg-surface-2 transition">
                            <span
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber/10 text-amber-deep"><i
                                    class="fa-solid fa-ruler"></i></span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-medium text-ink" data-md-label>Unit</span>
                                <span class="block text-xs text-mist truncate">Measurement units for inspection</span>
                            </span>
                            <i
                                class="fa-solid fa-chevron-right text-xs text-mist group-hover:text-amber-deep group-hover:translate-x-0.5 transition-transform shrink-0"></i>
                        </a>

                        <a href="#" data-md-item
                            class="group flex items-center gap-3 rounded-lg border border-line p-3 hover:border-amber hover:bg-surface-2 transition">
                            <span
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber/10 text-amber-deep"><i
                                    class="fa-solid fa-arrow-right-arrow-left"></i></span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-medium text-ink" data-md-label>Unit Conversion</span>
                                <span class="block text-xs text-mist truncate">Conversion factors between units</span>
                            </span>
                            <i
                                class="fa-solid fa-chevron-right text-xs text-mist group-hover:text-amber-deep group-hover:translate-x-0.5 transition-transform shrink-0"></i>
                        </a>
                    </div>
                </section>

                <!-- ================= SYSTEM ================= -->
                <section data-md-section class="border-t border-line pt-9">
                    <div class="flex items-baseline justify-between mb-4">
                        <h2 class="text-sm font-semibold text-ink">System</h2>
                        <span class="text-xs text-mist">1 item</span>
                    </div>
                    <div data-md-grid class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">

                        <a href="#" data-md-item
                            class="group flex items-center gap-3 rounded-lg border border-line p-3 hover:border-amber hover:bg-surface-2 transition">
                            <span
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber/10 text-amber-deep"><i
                                    class="fa-solid fa-gear"></i></span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-medium text-ink" data-md-label>Application Setup</span>
                                <span class="block text-xs text-mist truncate">Global inspection app settings</span>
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
            localStorage.setItem('inspection-report-md-view', view);
        } catch (e) {}
    };

    // Inisialisasi otomatis saat komponen pertama kali dimuat
    setTimeout(() => {
        this.$js.setMasterDataView(localStorage.getItem('inspection-report-md-view') || 'grid');
    }, 100);
</script>
