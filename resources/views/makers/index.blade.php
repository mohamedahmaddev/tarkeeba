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

<div class="mt-3" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:1rem">
    @forelse ($makers as $maker)
        <article class="card" style="padding:1rem">
            <h2 style="margin:0 0 .15rem;font-size:1.1rem"><a href="{{ $maker->url() }}">{{ $maker->name }}</a></h2>
            @if ($maker->name_en)
                <p class="muted" style="margin:0 0 .5rem;font-size:.85rem">{{ $maker->name_en }}</p>
            @endif
            @if ($maker->known_for)
                <p style="margin:0 0 .5rem">{{ $maker->known_for }}</p>
            @endif
            <p class="muted" style="margin:.5rem 0 0;font-size:.85rem">
                {{ $maker->reviews_count > 0 ? $maker->reviews_count.' تقييم' : 'لسه مفيش تقييمات' }}
                · {{ count($maker->sources ?? []) }} مصدر
            </p>
        </article>
    @empty
        <div class="card" style="padding:1rem">
            <p class="muted" style="margin:0">مفيش صنّاع مضافين لسه.</p>
        </div>
    @endforelse
</div>

<div class="mt-3">{{ $makers->links() }}</div>
@endsection
