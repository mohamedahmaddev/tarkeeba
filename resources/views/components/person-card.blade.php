@props(['person'])
<article class="card card-hover">
    <div class="row" style="gap:.8rem">
        <x-avatar :user="$person" large />
        <div>
            <div style="font-family: var(--font-display); font-size: 1.15rem">
                <a href="{{ $person->url() }}" style="color: var(--text)">{{ $person->name }}</a>
            </div>
            <div class="small muted">@{{ $person->username }}</div>
        </div>
    </div>
    <div class="row mt-2" style="gap:.4rem">
        <span class="chip chip-gold">{{ __('site.person.reputation') }} {{ $person->reputation }}</span>
        <span class="chip">{{ __('site.person.tiers.'.$person->tier()) }}</span>
        <span class="chip">{{ $person->formulas_count }} {{ __('site.person.formulas_count') }}</span>
    </div>
    @if ($person->bio)
        <p class="small muted mt-2" style="margin:0">{{ \Illuminate\Support\Str::limit($person->bio, 110) }}</p>
    @endif
</article>
