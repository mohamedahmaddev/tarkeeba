@props(['paginator'])
@php
    $current = (int) $paginator->currentPage();
    $last = (int) $paginator->lastPage();
    $window = 1;

    $pages = [];
    for ($p = 1; $p <= $last; $p++) {
        if ($p === 1 || $p === $last || abs($p - $current) <= $window) {
            $pages[] = $p;
        }
    }
@endphp
@if ($paginator->hasPages())
    <nav class="pager" aria-label="تصفح الصفحات">
        @if ($paginator->onFirstPage())
            <span class="pager-btn is-off" aria-disabled="true">‹ السابق</span>
        @else
            <a class="pager-btn" href="{{ $paginator->previousPageUrl() }}" rel="prev">‹ السابق</a>
        @endif

        <span class="pager-nums">
            @php $printed = 0; @endphp
            @foreach ($pages as $p)
                @if ($printed && $p - $printed > 1)
                    <span class="pager-gap" aria-hidden="true">…</span>
                @endif
                @if ($p === $current)
                    <span class="pager-btn is-current" aria-current="page">{{ number_format($p) }}</span>
                @else
                    <a class="pager-btn pager-num" href="{{ $paginator->url($p) }}" aria-label="صفحة {{ number_format($p) }}">{{ number_format($p) }}</a>
                @endif
                @php $printed = $p; @endphp
            @endforeach
        </span>

        @if ($paginator->hasMorePages())
            <a class="pager-btn" href="{{ $paginator->nextPageUrl() }}" rel="next">التالي ›</a>
        @else
            <span class="pager-btn is-off" aria-disabled="true">التالي ›</span>
        @endif

        @if ($current < $last)
            <a class="pager-btn pager-last" href="{{ $paginator->url($last) }}" rel="last">الأخير {{ number_format($last) }} ›</a>
        @else
            <span class="pager-btn pager-last is-off" aria-disabled="true">الأخير {{ number_format($last) }} ›</span>
        @endif

        <span class="pager-info">صفحة {{ number_format($current) }} من {{ number_format($last) }}</span>
    </nav>
@endif
