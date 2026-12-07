@props(['oil'])
<article class="card card-hover formula-card">
    <div class="formula-meta">
        @if ($oil->section)
            <span class="chip chip-gold">{{ $oil->section->name() }}</span>
        @endif
        @if ($oil->family)
            <span class="chip">{{ $oil->family }}</span>
        @endif
    </div>
    <h3 class="formula-title"><a href="{{ $oil->url() }}">{{ $oil->displayName() }}</a></h3>
    <p class="small muted" style="margin:0">
        {{ \Illuminate\Support\Str::limit($oil->description, 90) ?: __('site.oil.compare_hint') }}
    </p>
    <div class="card-foot">
        <span class="small muted">{{ $oil->offers_count }} {{ __('site.oil.offers_count') }}</span>
        <x-stars :value="$oil->rating_avg" :count="$oil->rating_count" />
    </div>
</article>
