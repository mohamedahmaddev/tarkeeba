@if ($paginator->hasPages())
    <nav class="pager" aria-label="تصفح الصفحات">
        @if ($paginator->onFirstPage())
            <span class="pager-btn is-off" aria-disabled="true">‹ السابق</span>
        @else
            <a class="pager-btn" href="{{ $paginator->previousPageUrl() }}" rel="prev">‹ السابق</a>
        @endif

        <span class="pager-info">صفحة {{ $paginator->currentPage() }} من {{ $paginator->lastPage() }}</span>

        @if ($paginator->hasMorePages())
            <a class="pager-btn" href="{{ $paginator->nextPageUrl() }}" rel="next">التالي ›</a>
        @else
            <span class="pager-btn is-off" aria-disabled="true">التالي ›</span>
        @endif
    </nav>
@endif
