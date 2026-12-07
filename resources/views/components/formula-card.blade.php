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
        <div class="ratio"><b>{{ $formula->oil_percent !== null ? rtrim(rtrim(number_format($formula->oil_percent, 2), '0'), '.') . '%' : '—' }}</b><span>{{ __('site.formula.oil_percent') }}</span></div>
        <div class="ratio"><b>{{ $formula->alcohol_percent !== null ? rtrim(rtrim(number_format($formula->alcohol_percent, 2), '0'), '.') . '%' : '—' }}</b><span>{{ __('site.formula.alcohol_percent') }}</span></div>
        <div class="ratio"><b>{{ $formula->maceration_days ?? '—' }}</b><span>{{ __('site.formula.maceration') }}</span></div>
    </div>
    <div class="card-foot">
        <a class="row small" href="{{ $formula->author->url() }}" style="gap:.45rem">
            <x-avatar :user="$formula->author" />
            <span class="muted">{{ $formula->author->name }}</span>
        </a>
        <x-stars :value="$formula->rating_avg" :count="$formula->rating_count" />
    </div>
</article>
