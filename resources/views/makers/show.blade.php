@extends('layouts.app')

@section('title', $maker->name)

@section('content')
<div class="row-between">
    <div>
        <h1 style="margin-block-end:.15rem">{{ $maker->name }}</h1>
            @if (\App\Models\Setting::flag('views_makers') && $maker->views_count > 0)
                <p class="small muted" style="margin:.35rem 0 0">{{ number_format($maker->views_count) }} مشاهدة</p>
            @endif
        <p class="muted" style="margin:0">
            @if ($maker->name_en){{ $maker->name_en }} · @endif
            محل / تاجر عطور
            @if ($area) · <a href="{{ route('makers.index', ['area' => $area['slug']]) }}">{{ $area['name'] }}</a>@endif
            @if ($maker->address) · {{ $maker->address }}@endif
        </p>
    </div>
    @if ($maker->website)
        <a class="btn btn-ghost" href="{{ $maker->website }}" target="_blank" rel="noopener nofollow">الموقع</a>
    @endif
</div>

<div class="card mt-3" style="padding:1rem">
    @if ($maker->known_for)
        <p style="margin:0 0 .75rem"><strong>معروف بإيه:</strong> {{ $maker->known_for }}</p>
    @endif
    <div style="line-height:1.9">{!! nl2br(e($maker->bio)) !!}</div>

    @if (! empty($maker->sources))
        <p class="muted" style="margin:1rem 0 0;font-size:.85rem">
            المصادر:
            @foreach ($maker->sources as $source)
                @if (! empty($source['url']))
                    <a href="{{ $source['url'] }}" target="_blank" rel="noopener nofollow">{{ $source['label'] }}</a>
                @else
                    <span>{{ $source['label'] }}</span>
                @endif
                @if (! $loop->last) · @endif
            @endforeach
        </p>
    @endif

    <p class="muted" style="margin:.75rem 0 0;font-size:.85rem">الصفحة دي مكتوبة بإيدينا من مصادر عامة، مش من صاحب البراند، ومفيش فيها أرقام أو تركيبات من عندنا.</p>
</div>

@if ($maker->group_mentions > 0)
    <div class="card mt-3" style="padding:1rem">
        <h2 style="margin:0 0 .4rem;font-size:1.05rem">بيتذكر في جروبات الصنّاع</h2>
        <p class="muted" style="margin:0;font-size:.9rem">الاسم ده اتذكر في {{ $maker->group_mentions }} بوست في جروبات تركيب العطور المصرية. دي إشارات ليه في الكلام، مش تقييمات، ومفيش هنا أي نص منقول.</p>
        @if ($maker->group_mentions_note)
            <p class="muted" style="margin:.4rem 0 0;font-size:.85rem">{{ $maker->group_mentions_note }}</p>
        @endif
    </div>
@endif

<div class="card mt-3" style="padding:1rem">
    <div class="row-between">
        <h2 style="margin:0;font-size:1.05rem">تقييمات الأعضاء</h2>
        <span class="muted" style="font-size:.9rem">
            @if ($average !== null)
                {{ $average }} من 5 · {{ $reviews->count() }} تقييم
            @else
                لسه مفيش تقييمات
            @endif
        </span>
    </div>

    @php($myReview = auth()->check() ? $reviews->firstWhere('user_id', auth()->id()) : null)
    @if ($myReview)
        <form method="post" action="{{ route('makers.review.delete', $maker->slug) }}" style="margin-block-start:.5rem">
            @csrf
            @method('delete')
            <button class="btn btn-plain btn-sm" type="submit">امسح تقييمي</button>
        </form>
    @endif

    @if ($reviews->isEmpty())
        <p class="muted" style="margin:.75rem 0 0">محدش قيّم لحد دلوقتي. أول تقييم بييجي من عضو حقيقي بيسجل على الموقع، ومفيش تقييمات من الفريق ولا أرقام من عندنا.</p>
    @else
        <ul style="list-style:none;padding:0;margin:.75rem 0 0;display:grid;gap:.75rem">
            @foreach ($reviews as $review)
                <li style="border-block-start:1px solid rgba(0,0,0,.08);padding-block-start:.6rem">
                    <strong>{{ $review->user?->name ?? 'عضو' }}</strong>
                    <span class="muted">· {{ $review->rating }} من 5 · {{ $review->created_at?->format('Y-m-d') }}</span>
                    @if ($review->body)
                        <p style="margin:.25rem 0 0">{{ $review->body }}</p>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif

    @if (session('status'))
        <p class="muted" style="margin:.75rem 0 0">{{ session('status') }}</p>
    @endif

    @auth
        <form method="post" action="{{ route('makers.review', $maker->slug) }}" style="margin-block-start:1rem;display:grid;gap:.5rem;max-width:34rem">
            @csrf
            <label style="font-size:.9rem">تقييمك
                <select name="rating" required style="margin-inline-start:.5rem">
                    @for ($i = 5; $i >= 1; $i--)
                        <option value="{{ $i }}">{{ $i }}</option>
                    @endfor
                </select>
            </label>
            <textarea name="body" rows="3" maxlength="1200" placeholder="جربت إيه؟ الريحة والثبات والفوحان عاملين إيه؟"></textarea>
            <div><button class="btn btn-gold btn-sm" type="submit">حط تقييمك</button></div>
            <p class="muted" style="margin:0;font-size:.8rem">تقييم واحد لكل عضو، وتقدر تعدله في أي وقت.</p>
        </form>
    @else
        <p class="muted" style="margin:.75rem 0 0"><a href="{{ route('login') }}">سجل دخول</a> عشان تحط تقييمك.</p>
    @endauth
</div>
@endsection
