@props(['oil'])
<article class="card card-hover formula-card">
    <div class="formula-meta">
        @if ($oil->section)
            <span class="chip chip-gold">{{ $oil->section->name() }}</span>
        @endif
        @if ($oil->family)
            <span class="chip">{{ $oil->family }}</span>
        @endif
        @if ($oil->is_reference)
            <span class="chip chip-soft">{{ __('site.oil.reference_chip') }}</span>
        @endif
    </div>
    <h3 class="formula-title"><a href="{{ $oil->url() }}">{{ $oil->displayName() }}</a></h3>
    @if (($oil->kind ?? 'raw') === 'clone')
        <span class="chip chip-gold" title="تركيب مستوحى، مش النسخة الأصلية">تركيب</span>
        @if ($oil->inspired_by && $oil->inspired_by !== $oil->name)
            <span class="small muted" dir="auto">مستوحى من {{ \Illuminate\Support\Str::limit($oil->inspired_by, 40) }}</span>
        @endif
    @endif
    <p class="small muted" style="margin:0">
        {{ \Illuminate\Support\Str::limit($oil->description, 90) ?: __('site.oil.compare_hint') }}
    </p>
    <div class="card-foot">
        @if ($oil->is_reference)
            <span class="small muted">{{ __('site.oil.reference_note') }}</span>
        @else
            <span class="small muted">{{ $oil->offers_count }} {{ __('site.oil.offers_count') }}</span>
        @endif
        <x-stars :value="$oil->rating_avg" :count="$oil->rating_count" />
    </div>
</article>
