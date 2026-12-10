@extends('layouts.app')

@section('title', __('site.house.plural'))

@inject('settings', \App\Services\Settings::class)

@section('content')
<div class="row-between">
    <h1>{{ __('site.house.plural') }}</h1>
    @auth
        <a class="btn btn-ghost" href="{{ route('houses.create') }}">{{ __('site.house.one') }}+</a>
    @endauth
</div>

<div class="grid grid-3">
    @forelse ($houses as $house)
        <a class="card card-hover" href="{{ $house->url() }}">
            <div class="row-between">
                <strong style="font-family: var(--font-display); font-size: 1.2rem">{{ $house->displayName() }}</strong>
                @if ($house->is_verified)<span class="chip chip-ok tiny">{{ __('site.house.verified') }}</span>@endif
            </div>
            <div class="small muted">{{ $house->country }}</div>
            <div class="row mt-2">
                <span class="chip">{{ $house->offers_count }} {{ __('site.oil.offers_count') }}</span>
                @if ($settings->on('house_kind_labels') && $house->kindLabel())<span class="chip chip-soft">{{ $house->kindLabel() }}</span>@endif
            </div>
        </a>
    @empty
        <p class="muted">{{ __('site.house.empty') }}</p>
    @endforelse
</div>

<x-pagination :paginator="$houses" />
@endsection
