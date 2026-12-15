@props([
    'paginator' => null,
])

@if($paginator && $paginator->hasPages())
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 px-5 py-3.5 border-t border-[#E5E7EB] bg-white text-sm">
        <p class="text-xs text-[#6B7280]">
            Menampilkan
            <span class="font-medium text-[#253047]">{{ $paginator->firstItem() ?? 0 }}</span>
            sampai
            <span class="font-medium text-[#253047]">{{ $paginator->lastItem() ?? 0 }}</span>
            dari
            <span class="font-medium text-[#253047]">{{ $paginator->total() }}</span>
            data
        </p>

        <div>
            {{ $paginator->onEachSide(1)->links() }}
        </div>
    </div>
@endif
