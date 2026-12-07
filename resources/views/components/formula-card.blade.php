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
    <div class="ratios">
        <div class="ratio"><b>{{ optional($formula->batches->first())->oilSharePercent() !== null ? rtrim(rtrim(number_format((float) $formula->batches->first()->oilSharePercent(), 2), '0'), '.') . '%' : '—' }}</b><span>{{ __('site.roles.oil') }}</span></div>
        <div class="ratio"><b>{{ optional($formula->batches->first())->alcoholSharePercent() !== null ? rtrim(rtrim(number_format((float) $formula->batches->first()->alcoholSharePercent(), 2), '0'), '.') . '%' : '—' }}</b><span>{{ __('site.roles.alcohol') }}</span></div>
        <div class="ratio"><b>{{ optional($formula->batches->first())->rest_days ?? '—' }}</b><span>{{ __('site.batch.rest_days') }}</span></div>
    </div>
    <div class="card-foot">
        <a class="row small" href="{{ $formula->author->url() }}" style="gap:.45rem">
            <x-avatar :user="$formula->author" />
            <span class="muted">{{ $formula->author->name }}</span>
        </a>
        <x-stars :value="$formula->rating_avg" :count="$formula->rating_count" />
    </div>
</article>
