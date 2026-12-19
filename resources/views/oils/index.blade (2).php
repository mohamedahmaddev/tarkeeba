@extends('layouts.app')

@section('title', __('site.oil.plural'))

@section('content')
<div class="row-between">
    <div>
        <h1 style="margin-block-end:.2rem">{{ __('site.oil.plural') }}</h1>
        <p class="muted" style="margin:0">{{ __('site.oil.compare_hint') }}</p>
        @inject('settings', \App\Services\Settings::class)
        @if ($settings->on('oils_reference_scope'))
            <p class="small muted mt-2" style="margin:0;max-width:70ch">{{ __('site.safety.reference_scope') }}</p>
        @endif
    </div>
    @auth
        <a class="btn btn-gold" href="{{ route('oils.create') }}">{{ __('site.actions.add_oil') }}</a>
    @endauth
</div>

<x-banner key="oils" />

@if ($section)
    <p class="row small mt-2" style="gap:.5rem"><span class="chip">{{ $section->name() }}</span><a href="{{ route('oils.index') }}">{{ __('site.sections.all_oils') }}</a></p>
@endif
<form class="filter-bar mt-3" method="get" action="{{ route('oils.index') }}">
    @if ($section)<input type="hidden" name="section" value="{{ $section->slug }}">@endif
    <div class="field">
        <label for="q">{{ __('site.filters.q') }}</label>
        <input id="q" type="search" name="q" value="{{ $filters['q'] ?? '' }}">
    </div>
    <div class="field">
        <label for="family">{{ __('site.oil.family') }}</label>
        <select id="family" name="family">
            <option value="">{{ __('site.filters.all') }}</option>
            @foreach ($families as $family)
                <option value="{{ $family }}" @selected(($filters['family'] ?? '') === $family)>{{ $family }}</option>
            @endforeach
        </select>
    </div>
    <div class="field">
        <label for="scope">{{ __('site.filters.scope') }}</label>
        <select id="scope" name="scope">
            @foreach (['' => 'scope_all', 'offers' => 'scope_offers', 'reference' => 'scope_reference'] as $value => $key)
                <option value="{{ $value }}" @selected(($filters['scope'] ?? '') === $value)>{{ __('site.filters.'.$key) }}</option>
            @endforeach
        </select>
    </div>
    <div class="field">
        <label for="sort">{{ __('site.filters.sort') }}</label>
        <select id="sort" name="sort">
            @foreach (['popular', 'rating', 'newest', 'name'] as $key)
                <option value="{{ $key }}" @selected(($filters['sort'] ?? '') === $key)>{{ __('site.filters.'.$key) }}</option>
            @endforeach
        </select>
    </div>
    <button class="btn btn-ghost" type="submit">{{ __('site.actions.filter') }}</button>
</form>

<p class="small muted mt-3">
    {{ __('site.filters.results', ['count' => number_format($oils->total())]) }}
    @if (! empty($aliases))
        <span class="muted">— {{ __('site.filters.also_searching', ['terms' => implode(' · ', $aliases)]) }}</span>
    @endif
</p>

<div class="grid grid-3">
    @forelse ($oils as $oil)
        <x-oil-card :oil="$oil" />
    @empty
        <p class="muted">{{ __('site.oil.empty') }}</p>
    @endforelse
</div>

<x-pagination :paginator="$oils" />
@endsection
