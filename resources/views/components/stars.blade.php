@props(['value' => 0, 'count' => null])
@php
    $rating = (float) $value;
    $percent = max(0, min(100, ($rating / 5) * 100));
    $star = '<svg viewBox="0 0 24 24" width="13" height="13" fill="currentColor" aria-hidden="true"><path d="M12 2.6l2.9 6.1 6.6.9-4.8 4.6 1.2 6.6L12 17.6 6.1 20.8l1.2-6.6L2.5 9.6l6.6-.9z"/></svg>';
@endphp
@if ((int) $count === 0)
    <span class="stars-value muted">{{ __('site.review.none_yet') }}</span>
@else
    <span class="stars" title="{{ number_format($rating, 1) }} / 5">
        <span class="stars-track" aria-hidden="true">{!! str_repeat($star, 5) !!}<span class="stars-fill" style="width: {{ $percent }}%">{!! str_repeat($star, 5) !!}</span></span>
        <span class="stars-value">
            {{ number_format($rating, 1) }}@if ($count !== null) · {{ __('site.review.count', ['count' => $count]) }}@endif
        </span>
    </span>
@endif
