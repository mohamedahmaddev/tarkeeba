@extends('layouts.app')

@section('title', 'مناطق صناعة العطور في مصر')

@section('content')
<div class="row-between">
    <div>
        <h1 style="margin-block-end:.2rem">مناطق صناعة العطور في مصر</h1>
        <p class="muted" style="margin:0;max-width:70ch">المناطق اللي بتبيع الزيوت والخامات والعبوات، وكل واحدة معاها مصدرها. مفيش منطقة هنا إلا لما لقينا مصدر عام بيقولها.</p>
    </div>
</div>

<div class="grid-2 mt-3" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(320px,1fr));gap:1rem">
    @foreach ($areas as $area)
        <article class="card" style="padding:1rem">
            <h2 style="margin:0 0 .25rem;font-size:1.15rem">{{ $area['name'] }}</h2>
            <p class="muted" style="margin:0 0 .5rem;font-size:.9rem">{{ $area['where'] }}</p>
            <p style="margin:0 0 .5rem"><strong>بيتباع فيه إيه:</strong> {{ $area['what'] }}</p>
            <p style="margin:0 0 .5rem"><strong>ليه يهمك:</strong> {{ $area['why'] }}</p>
            <p style="margin:0 0 .5rem"><strong>نصيحة عملية:</strong> {{ $area['tip'] }}</p>
            <p style="margin:.6rem 0 0">
                <a class="btn btn-ghost btn-sm" href="{{ route('makers.index', ['area' => $area['slug']]) }}">أشهر صنّاع العطور في المنطقة دي</a>
                @if (($area['makers_count'] ?? 0) > 0)
                    <span class="muted" style="font-size:.85rem">{{ $area['makers_count'] }} محل وتاجر مربوط بالمنطقة</span>
                @endif
            </p>
            <p class="muted" style="margin:.5rem 0 0;font-size:.85rem">
                المصادر:
                @foreach ($area['sources'] as $i => $source)
                    <a href="{{ $source['url'] }}" target="_blank" rel="noopener nofollow">{{ $source['label'] }}</a>@if (! $loop->last) · @endif
                @endforeach
            </p>
        </article>
    @endforeach
</div>

<div class="card mt-3" style="padding:1rem">
    <h2 style="margin:0 0 .25rem;font-size:1.05rem">القسم لسه بيتبني</h2>
    <p class="muted" style="margin:0">دلوقتي فيه أربع مناطق كل واحدة بمصدرها. المناطق التانية وصفحات المحلات بتتضاف واحدة واحدة، وكل اسم بنحتاج نقدر نشاور على مصدر بيقوله. لو انت صاحب محل أو تاجر في منطقة مش مذكورة، ابعتلنا ولينك صفحتك وهنضيفها.</p>
</div>
@endsection
