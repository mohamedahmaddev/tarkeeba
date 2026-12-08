@extends('layouts.app')

@section('title', __('site.notify.title'))

@section('content')
<div class="row-between">
    <div>
        <h1 style="margin-block-end:.2rem">{{ __('site.notify.title') }}</h1>
        <p class="muted" style="margin:0">{{ __('site.notify.lead') }}</p>
    </div>
    @if ($notifications->isNotEmpty())
        <form method="post" action="{{ route('notifications.clear') }}">
            @csrf
            <button class="btn btn-plain btn-sm" type="submit">{{ __('site.notify.clear') }}</button>
        </form>
    @endif
</div>

<div class="stack mt-3">
    @forelse ($notifications as $notification)
        <article class="card">
            @php($kind = $notification->data['kind'] ?? '')
            <div class="small muted">
                {{ $kind !== '' ? __('site.notify.kinds.'.$kind, ['name' => $notification->data['actor'] ?? '']) : ($notification->data['label'] ?? '') }}
            </div>
            <h3 class="formula-title" style="margin:.2rem 0 0"><a href="{{ $notification->data['url'] ?? '#' }}">{{ $notification->data['title'] ?? '' }}</a></h3>
            <div class="tiny muted mt-1">{{ $notification->created_at?->diffForHumans() }}</div>
        </article>
    @empty
        <p class="muted">{{ __('site.notify.empty') }}</p>
    @endforelse
</div>
@endsection
