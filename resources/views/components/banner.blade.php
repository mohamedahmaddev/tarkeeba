@props(['key'])
@php $banner = config('images.banners.'.$key); @endphp
@if ($banner)
    <figure class="page-banner">
        <img src="{{ $banner['image'] }}" alt="" width="1200" height="420" loading="lazy" decoding="async">
    </figure>
@endif
