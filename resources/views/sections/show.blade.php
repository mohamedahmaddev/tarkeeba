@extends('layouts.app')

@section('title', $section->name())

@section('content')
<nav class="small muted">
    <a href="{{ route('sections.index') }}">{{ __('site.sections.title') }}</a>
    @if ($section->parent)
        › <a href="{{ $section->parent->url() }}">{{ $section->parent->name() }}</a>
    @endif
</nav>

<div class="row-between mt-1">
    <div>
        <h1 style="margin-block-end:.3rem"><span class="row" style="gap:.5rem"><x-section-badge :section="$section" /> {{ $section->name() }}</span></h1>
        <p class="muted" style="margin:0">{{ $section->description() }}</p>
    </div>
    @auth
        <a class="btn btn-gold" href="{{ route('formulas.create', ['section' => $section->slug]) }}">{{ __('site.nav.new_formula') }}</a>
    @endauth
</div>

@if ($section->children->isNotEmpty())
    <div class="row mt-3">
        @foreach ($section->children as $child)
            <a class="chip chip-gold" href="{{ $child->url() }}">{{ $child->name() }}</a>
        @endforeach
    </div>
@endif

<form class="filter-bar mt-3" method="get" action="{{ $section->url() }}">
    <div class="field">
        <label for="q">{{ __('site.filters.q') }}</label>
        <input id="q" type="search" name="q" value="{{ $filters['q'] ?? '' }}">
    </div>
    <div class="field">
        <label for="sort">{{ __('site.filters.sort') }}</label>
        <select id="sort" name="sort">
            @foreach (['newest' => 'newest', 'rating' => 'rating', 'popular' => 'popular'] as $key => $label)
                <option value="{{ $key }}" @selected(($filters['sort'] ?? '') === $key)>{{ __('site.filters.'.$label) }}</option>
            @endforeach
        </select>
    </div>
    <button class="btn btn-ghost" type="submit">{{ __('site.actions.filter') }}</button>
</form>

@if ($oils->isNotEmpty())
    <section class="mt-2">
        <div class="section-head"><h2>{{ __('site.oil.plural') }}</h2></div>
        <div class="grid grid-4">
            @foreach ($oils as $oil)
                <x-oil-card :oil="$oil" />
            @endforeach
        </div>
    </section>
@endif

<section class="mt-4">
    <div class="section-head"><h2>{{ __('site.formula.plural') }}</h2></div>
    <div class="grid grid-3">
        @forelse ($formulas as $formula)
            <x-formula-card :formula="$formula" />
        @empty
            <p class="muted">{{ __('site.formula.empty') }}</p>
        @endforelse
    </div>
    <x-pagination :paginator="$formulas" />
</section>
@endsection
