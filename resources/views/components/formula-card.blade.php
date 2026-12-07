@props(['formula'])
<article class="card card-hover formula-card">
    <div class="formula-meta">
        @if ($formula->section)
            <a class="chip chip-gold" href="{{ $formula->section->url() }}">{{ $formula->section->name() }}</a>
        @endif
        @if (! $formula->isPublished())
            <span class="chip chip-danger">{{ __('site.formula.status_'.$formula->status) }}</span>
        @endif
    </div>
    <h3 class="formula-title"><a href="{{ $formula->url() }}">{{ $formula->title }}</a></h3>
    <div class="formula-meta">
        @if ($formula->oil)
            <a class="chip" href="{{ $formula->oil->url() }}">{{ $formula->oil->displayName() }}</a>
        @endif
    </div>
    @php $batch = $formula->batches->first(); @endphp
    <div class="ratios">
        <div class="ratio">
            @if ($batch?->oilSharePercent() !== null)
                <b>{{ rtrim(rtrim(number_format((float) $batch->oilSharePercent(), 2), '0'), '.') }}%</b>
            @else
                <b class="ratio-none">{{ __('site.misc.not_set') }}</b>
            @endif
            <span>{{ __('site.roles.oil') }}</span>
        </div>
        <div class="ratio">
            @if ($batch?->alcoholSharePercent() !== null)
                <b>{{ rtrim(rtrim(number_format((float) $batch->alcoholSharePercent(), 2), '0'), '.') }}%</b>
            @else
                <b class="ratio-none">{{ __('site.misc.not_set') }}</b>
            @endif
            <span>{{ __('site.roles.alcohol') }}</span>
        </div>
        <div class="ratio">
            @if ($batch?->rest_days !== null)
                <b>{{ $batch->rest_days }}</b>
            @else
                <b class="ratio-none">{{ __('site.misc.not_set') }}</b>
            @endif
            <span>{{ __('site.batch.rest_days') }}</span>
        </div>
    </div>
    <div class="card-foot">
        <a class="row small" href="{{ $formula->author->url() }}" style="gap:.45rem">
            <x-avatar :user="$formula->author" />
            <span class="muted">{{ $formula->author->name }}</span>
        </a>
        <x-stars :value="$formula->rating_avg" :count="$formula->rating_count" />
    </div>
</article>
