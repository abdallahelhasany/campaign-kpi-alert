@if ($paginator->hasPages())
    <nav class="pager" role="navigation" aria-label="Pagination">
        <span>Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }} ({{ $paginator->total() }} alerts)</span>
        <span class="actions">
            @if ($paginator->onFirstPage())
                <span class="btn secondary small" style="opacity:.45">Previous</span>
            @else
                <a class="btn secondary small" href="{{ $paginator->previousPageUrl() }}" rel="prev">Previous</a>
            @endif
            @if ($paginator->hasMorePages())
                <a class="btn secondary small" href="{{ $paginator->nextPageUrl() }}" rel="next">Next</a>
            @else
                <span class="btn secondary small" style="opacity:.45">Next</span>
            @endif
        </span>
    </nav>
@endif
