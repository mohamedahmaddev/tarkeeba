@extends('layouts.app')

@section('title', __('site.formula.plural'))

@section('content')
<div class="row-between">
    <div>
        <h1 style="margin-block-end:.2rem">{{ __('site.formula.plural') }}</h1>
        <p class="muted" style="margin:0">{{ __('site.home.hero_sub') }}</p>
    </div>
    @auth
        <a class="btn btn-gold" href="{{ route('formulas.create') }}">{{ __('site.nav.new_formula') }}</a>
    @endauth
</div>

<x-banner key="formulas" />

<form class="filter-bar mt-3" method="get" action="{{ route('formulas.index') }}">
    <div class="field">
        <label for="q">{{ __('site.filters.q') }}</label>
        <input id="q" type="search" name="q" value="{{ $filters['q'] ?? '' }}">
    </div>
    <div class="field">
        <label for="section">{{ __('site.filters.section') }}</label>
        <select id="section" name="section">
            <option value="">{{ __('site.filters.all') }}</option>
            @foreach ($sections as $item)
                <option value="{{ $item->slug }}" @selected(($section?->slug) === $item->slug)>
                    {{ $item->parent ? $item->parent->name().' — ' : '' }}{{ $item->name() }}
                </option>
            @endforeach
        </select>
    </div>
    <div class="field">
        <label for="sort">{{ __('site.filters.sort') }}</label>
        <select id="sort" name="sort">
            @foreach (['newest', 'rating', 'popular'] as $key)
                <option value="{{ $key }}" @selected(($filters['sort'] ?? '') === $key)>{{ __('site.filters.'.$key) }}</option>
            @endforeach
        </select>
    </div>
    <button class="btn btn-ghost" type="submit">{{ __('site.actions.filter') }}</button>
    <a class="btn btn-plain" href="{{ route('formulas.index') }}">{{ __('site.actions.clear') }}</a>
</form>

<div class="grid grid-3">
    @forelse ($formulas as $formula)
        <x-formula-card :formula="$formula" />
    @empty
        <p class="muted">{{ __('site.formula.empty') }}</p>
    @endforelse
</div>

<x-pagination :paginator="$formulas" />
@endsection
