@props(['paginator', 'itemLabel' => 'wisata', 'navigationLabel' => 'Halaman katalog wisata', 'compactSinglePage' => false])
@if($paginator->total() > 0)
    <div @class([
        'sr-only' => $compactSinglePage && !$paginator->hasPages(),
        'mt-9 flex flex-col items-center justify-between gap-5 border-t border-primary/10 pt-6 text-sm sm:flex-row' => !$compactSinglePage || $paginator->hasPages(),
    ])>
        <p class="text-ink/65">Menampilkan {{ $paginator->firstItem() ?? 0 }}–{{ $paginator->lastItem() ?? 0 }} dari {{ $paginator->total() }} {{ $itemLabel }}</p>
        @if($paginator->hasPages())
            <nav aria-label="{{ $navigationLabel }}" class="flex flex-wrap items-center justify-center gap-3">
                @if($paginator->onFirstPage())<span class="rounded-full border border-primary/10 px-4 py-2 text-ink/40" aria-disabled="true">← Sebelumnya</span>@else<a rel="prev" class="rounded-full border border-primary/25 px-4 py-2 text-primary hover:bg-primary/5" href="{{ $paginator->previousPageUrl() }}">← Sebelumnya</a>@endif
                <span aria-current="page" class="text-xs font-medium">{{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}</span>
                @if($paginator->hasMorePages())<a rel="next" class="rounded-full bg-primary px-4 py-2 text-white hover:bg-ink" href="{{ $paginator->nextPageUrl() }}">Berikutnya →</a>@else<span class="rounded-full border border-primary/10 px-4 py-2 text-ink/40" aria-disabled="true">Berikutnya →</span>@endif
            </nav>
        @endif
    </div>
@endif
