@extends('layouts.app')

@section('title', 'صنّاع وبراندات عطور مصرية')

@section('content')
<div class="row-between">
    <div>
        <h1 style="margin-block-end:.2rem">صنّاع وبراندات عطور مصرية</h1>
        <p class="muted" style="margin:0;max-width:70ch">كل اسم هنا مذكور في مصدر عام، ولينك المصدر على صفحته. الصفحات مكتوبة بإيدينا من المصادر، والتقييمات بتيجي من أعضاء حقيقيين بس.</p>
    </div>
    <a class="btn btn-ghost" href="{{ route('pages.areas') }}">مناطق العطور</a>
</div>

<form method="get" action="{{ route('makers.index') }}" class="mt-3" style="display:flex;gap:.5rem;flex-wrap:wrap;align-items:center">
    @if ($activeArea !== '')
        <input type="hidden" name="area" value="{{ $activeArea }}">
    @endif
    <input type="search" name="q" value="{{ $q }}" placeholder="دور بالاسم أو بالحاجة المشهورة بيها" style="max-width:22rem">
    <button class="btn btn-ghost btn-sm" type="submit">دور</button>
    @if ($q !== '' || $activeArea !== '')
        <a class="btn btn-plain btn-sm" href="{{ route('makers.index') }}">امسح الفلتر</a>
    @endif
</form>

<div class="mt-2" style="display:flex;gap:.4rem;flex-wrap:wrap">
    <a class="chip {{ $activeArea === '' ? 'active' : '' }}" href="{{ route('makers.index', array_filter(['q' => $q ?: null])) }}">كل الصنّاع</a>
    <a class="chip {{ $activeArea === 'online' ? 'active' : '' }}" href="{{ route('makers.index', array_filter(['area' => 'online', 'q' => $q ?: null])) }}">أونلاين ({{ $onlineCount }})</a>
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
            <p style="margin:0 0 .5rem;font-size:.8rem">
                <span class="chip">{{ $maker->kind === 'shop' ? 'محل / تاجر' : 'براند' }}</span>
            </p>
            @if ($maker->known_for)
                <p style="margin:0 0 .5rem">{{ $maker->known_for }}</p>
            @endif
            @php($makerArea = collect($areas)->firstWhere('slug', $maker->area_slug))
            <p class="muted" style="margin:.5rem 0 0;font-size:.85rem">
                {{ $makerArea['name'] ?? 'أونلاين' }} ·
                {{ $maker->reviews_count > 0 ? $maker->reviews_count.' تقييم' : 'لسه مفيش تقييمات' }}
                @php($sourcedCount = collect($maker->sources ?? [])->whereNotNull('url')->count())
                · {{ $sourcedCount > 0 ? $sourcedCount.' مصدر' : 'بترشيح من صاحب الموقع' }}
            </p>
        </article>
    @empty
        <div class="card" style="padding:1rem">
            @if ($activeArea !== '' && $activeArea !== 'online')
                <p class="muted" style="margin:0 0 .5rem">مفيش صانع مربوط بالمنطقة دي لحد دلوقتي. إحنا بنربط الصانع بمنطقة بس لما مصدر يقول إنه فيها.</p>
                <a class="btn btn-ghost btn-sm" href="{{ route('makers.index') }}">شوف كل الصنّاع</a>
            @elseif ($q !== '')
                <p class="muted" style="margin:0">مفيش نتايج للبحث ده.</p>
            @else
                <p class="muted" style="margin:0">مفيش صنّاع مضافين لسه.</p>
            @endif
        </div>
    @endforelse
</div>

<div class="mt-3">{{ $makers->links() }}</div>
@endsection
