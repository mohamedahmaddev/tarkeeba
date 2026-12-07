@props(['value' => 0, 'count' => null])
@php
    $rating = (float) $value;
    $percent = max(0, min(100, ($rating / 5) * 100));
@endphp
@if ($count === 0)
    <span class="stars-value muted">{{ __('site.review.none_yet') }}</span>
@else
    <span class="stars" title="{{ number_format($rating, 1) }} / 5">
        <span class="stars-track" aria-hidden="true">
            ★★★★★
            <span class="stars-fill" style="width: {{ $percent }}%">★★★★★</span>
        </span>
        <span class="stars-value">
            {{ number_format($rating, 1) }}@if ($count !== null) · {{ __('site.review.count', ['count' => $count]) }}@endif
        </span>
    </span>
@endif
