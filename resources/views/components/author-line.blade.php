@props(['user', 'date' => null, 'label' => null])
@if ($user)
    <div class="author-line">
        <x-avatar :user="$user" />
        <div class="author-meta">
            <a class="author-name" href="{{ $user->url() }}">{{ $user->name }}</a>
            <span class="tiny muted">
                <span class="rep-chip" title="{{ __('site.person.reputation') }}">{{ $user->reputation }}</span>
                @if ($label) · {{ $label }} @endif
                @if ($date) · <time datetime="{{ $date->toIso8601String() }}">{{ $date->isoFormat('LL') }}</time> @endif
            </span>
        </div>
    </div>
@endif
