@props(['user', 'date' => null, 'label' => null])
@if ($user)
    <div class="author-line">
        <x-avatar :user="$user" />
        <div class="author-meta">
            <a class="author-name" href="{{ $user->url() }}"><bdi>{{ $user->name }}</bdi></a>
            @if ($user->is_team)
                <span class="chip chip-gold" title="{{ __('site.team.tooltip') }}">{{ __('site.team.chip') }}</span>
            @endif
            <span class="tiny muted">
                <span class="rep-chip" title="{{ __('site.person.reputation') }}">{{ $user->reputation }}</span>
                @if ($label) · <span>{{ $label }}</span> @endif
                @if ($date) · <time datetime="{{ $date->toIso8601String() }}">{{ $date->isoFormat('LL') }}</time> @endif
            </span>
        </div>
    </div>
@endif
