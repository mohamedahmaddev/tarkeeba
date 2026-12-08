@extends('layouts.app')

@section('title', 'محلات وتجار العطور في مصر')

@section('content')
<div class="row-between">
    <div>
        <h1 style="margin-block-end:.2rem">محلات وتجار العطور في مصر</h1>
        <p class="muted" style="margin:0;max-width:70ch">محلات وتجار على الأرض في الجامع الأحمر والعتبة والحسين والأزهر، اللي الناس بتروح تشتري منهم الزيت الخام ومستلزمات التركيب. كل محل معاه مصدره، واللي لسه مفيش له مصدر مكتوب عليه إنه بترشيح من صاحب الموقع.</p>
    </div>
    <a class="btn btn-ghost" href="{{ route('pages.areas') }}">مناطق العطور</a>
</div>

<form method="get" action="{{ route('makers.index') }}" class="mt-3" style="display:flex;gap:.5rem;flex-wrap:wrap;align-items:center">
    @if ($activeArea !== '')
        <input type="hidden" name="area" value="{{ $activeArea }}">
    @endif
    <input type="search" name="q" value="{{ $q }}" placeholder="دور باسم المحل أو الشارع" style="max-width:22rem">
    <button class="btn btn-ghost btn-sm" type="submit">دور</button>
    @if ($q !== '' || $activeArea !== '')
        <a class="btn btn-plain btn-sm" href="{{ route('makers.index') }}">امسح الفلتر</a>
    @endif
</form>

<div class="mt-2" style="display:flex;gap:.4rem;flex-wrap:wrap">
    <a class="chip {{ $activeArea === '' ? 'active' : '' }}" href="{{ route('makers.index', array_filter(['q' => $q ?: null])) }}">كل المحلات</a>
    <a class="chip {{ $activeArea === 'online' ? 'active' : '' }}" href="{{ route('makers.index', array_filter(['area' => 'online', 'q' => $q ?: null])) }}">بلا منطقة ({{ $onlineCount }})</a>
    @foreach ($areas as $area)
        <a class="chip {{ $activeArea === $area['slug'] ? 'active' : '' }}" href="{{ route('makers.index', array_filter(['area' => $area['slug'], 'q' => $q ?: null])) }}">{{ $area['name'] }} ({{ $area['makers_count'] }})</a>
    @endforeach
</div>

<div class="mt-3" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:1rem">
    @forelse ($makers as $maker)
        <article class="card" style="padding:1rem">
            <h2 style="margin:0 0 .15rem;font-size:1.1rem"><a href="{{ $maker->url() }}">{{ $maker->name }}</a></h2>
            @if ($maker->name_en)
                <p class="muted" style="margin:0 0 .5rem;font-size:.85rem">{{ $maker->name_en }}</p>
            @endif
            @if ($maker->address)
                <p class="muted" style="margin:0 0 .4rem;font-size:.85rem">{{ $maker->address }}</p>
            @endif
            @if ($maker->known_for)
                <p style="margin:0 0 .5rem">{{ $maker->known_for }}</p>
            @endif
            @php($makerArea = collect($areas)->firstWhere('slug', $maker->area_slug))
            <p class="muted" style="margin:.5rem 0 0;font-size:.85rem">
                {{ $makerArea['name'] ?? 'سوق تاني' }} ·
                {{ $maker->reviews_count > 0 ? $maker->reviews_count.' تقييم' : 'لسه مفيش تقييمات' }}
                @php($sourcedCount = collect($maker->sources ?? [])->whereNotNull('url')->count())
                · {{ $sourcedCount > 0 ? $sourcedCount.' مصدر' : 'بترشيح من صاحب الموقع' }}
            </p>
        </article>
    @empty
        <div class="card" style="padding:1rem">
            @if ($activeArea !== '' && $activeArea !== 'online')
                <p class="muted" style="margin:0 0 .5rem">مفيش محل مربوط بالمنطقة دي لحد دلوقتي. إحنا بنربط المحل بمنطقة بس لما عنوانه أو مصدره يقول إنه فيها.</p>
                <a class="btn btn-ghost btn-sm" href="{{ route('makers.index') }}">شوف كل المحلات</a>
            @elseif ($q !== '')
                <p class="muted" style="margin:0">مفيش نتايج للبحث ده.</p>
            @else
                <p class="muted" style="margin:0">مفيش محلات مضافة لسه.</p>
            @endif
        </div>
    @endforelse
</div>

<div class="mt-3">{{ $makers->links('pagination.simple') }}</div>
@endsection
