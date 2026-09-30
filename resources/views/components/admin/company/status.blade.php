<div>
    @if ($item->status === 'active')
        <span
            class="inline-flex rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700 border border-emerald-200">active</span>
    @else
        <span
            class="inline-flex rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-600 border border-line">inactive</span>
    @endif
</div>
