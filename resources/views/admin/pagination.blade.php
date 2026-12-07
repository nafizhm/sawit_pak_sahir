@if ($paginator->hasPages())
    <nav class="pagination" aria-label="Paginasi">
        @if ($paginator->previousPageUrl())
            <a class="button secondary" href="{{ $paginator->previousPageUrl() }}">Sebelumnya</a>
        @endif
        <span>Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}</span>
        @if ($paginator->nextPageUrl())
            <a class="button secondary" href="{{ $paginator->nextPageUrl() }}">Berikutnya</a>
        @endif
    </nav>
@endif
