@php($rows = array_merge($cloneHouses['rated'], $cloneHouses['unrated']))
<section class="card mt-4">
    <div class="section-head">
        <h2 style="margin:0">مين بيعمل التركيبة دي؟</h2>
        @if ($cloneHouses['ranked'])
            <span class="small muted">الترتيب من تقييمات الأعضاء على عروض البيوت</span>
        @endif
    </div>

    @if ($rows === [])
        <p class="small muted" style="margin:.5rem 0 0" dir="auto">
            لسه محدش سجّل بيت بيبيع التركيبة دي. لو بتعرف بيت بيعملها، ضيفه من الفورم اللي تحت.
        </p>
    @else
        @unless ($cloneHouses['ranked'])
            <p class="small muted" style="margin:.5rem 0 .8rem" dir="auto">
                لسه مفيش تقييمات كفاية ({{ $cloneHouses['total_ratings'] }} تقييم) نحكم بيها مين الأقرب للأصل،
                فالبيوت معروضة من غير ترتيب.
            </p>
        @endunless

        <ul class="stack-sm" style="list-style:none;padding:0;margin:0">
            @foreach ($rows as $i => $row)
                <li class="row-between" style="gap:.6rem;padding:.5rem 0;border-block-end:1px solid rgba(0,0,0,.06)">
                    <div class="row" style="gap:.5rem;flex-wrap:wrap">
                        @if ($cloneHouses['ranked'])
                            <span class="mono small muted">{{ $i + 1 }}</span>
                        @endif
                        <a href="{{ $row['house']?->url() }}">{{ $row['house']?->displayName() }}</a>
                        @if ($cloneHouses['best'] && $row['house']?->id === $cloneHouses['best'])
                            <span class="chip chip-gold">الأقرب للأصل حسب تقييمات الأعضاء</span>
                        @endif
                        @if ($row['house']?->is_verified)
                            <span class="chip chip-ok tiny">موثّق</span>
                        @endif
                    </div>
                    <div class="row" style="gap:.5rem;align-items:center">
                        <span class="small muted">{{ $row['offers'] }} {{ $row['offers'] === 1 ? 'عرض' : 'عروض' }}</span>
                        @if ($row['ratings'] > 0)
                            <x-stars :value="$row['rating']" :count="$row['ratings']" />
                        @else
                            <span class="small muted">من غير تقييم لسه</span>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</section>
