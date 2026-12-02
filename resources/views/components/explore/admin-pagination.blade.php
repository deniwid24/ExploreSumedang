@props(['paginator'])
<div class="es-admin-pagination">
    <p>Menampilkan {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ $paginator->total() }} entri</p>
    @if($paginator->hasPages())
        <nav aria-label="Halaman hasil">
            @if($paginator->previousPageUrl())
                <a rel="prev" href="{{ $paginator->previousPageUrl() }}">Sebelumnya</a>
            @endif
            @foreach($paginator->getUrlRange(max(1, $paginator->currentPage() - 2), min($paginator->lastPage(), $paginator->currentPage() + 2)) as $page => $url)
                @if($page === $paginator->currentPage())
                    <span aria-current="page">{{ $page }}</span>
                @else
                    <a href="{{ $url }}" aria-label="Halaman {{ $page }}">{{ $page }}</a>
                @endif
            @endforeach
            @if($paginator->nextPageUrl())
                <a rel="next" href="{{ $paginator->nextPageUrl() }}">Selanjutnya</a>
            @endif
        </nav>
    @endif
</div>
