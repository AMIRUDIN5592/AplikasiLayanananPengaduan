@if ($paginator->hasPages())
    <nav class="pagination" aria-label="Halaman hasil">
        <p>Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}</p>
        <div>
            @if ($paginator->previousPageUrl())
                <a class="button button--secondary" rel="prev" href="{{ $paginator->previousPageUrl() }}">Sebelumnya</a>
            @endif
            @if ($paginator->nextPageUrl())
                <a class="button button--secondary" rel="next" href="{{ $paginator->nextPageUrl() }}">Berikutnya</a>
            @endif
        </div>
    </nav>
@endif
