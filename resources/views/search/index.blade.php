@extends('layouts.app')

@section('title', __('site.search.title'))

@section('content')
<h1>{{ __('site.search.title') }}</h1>

<form class="filter-bar" method="get" action="{{ route('search.index') }}">
    <div class="field" style="flex:3 1 260px">
        <label for="q">{{ __('site.filters.q') }}</label>
        <input id="q" type="search" name="q" value="{{ $results['term'] }}" placeholder="{{ __('site.search.placeholder') }}">
    </div>
    <div class="field">
        <label for="type">{{ __('site.search.content_type') }}</label>
        <select id="type" name="type">
            <option value="">{{ __('site.search.all') }}</option>
            @foreach (['questions' => 'qa', 'formulas' => 'formula.plural', 'oils' => 'oil.plural', 'people' => 'person.plural'] as $key => $label)
                <option value="{{ $key }}" @selected($type === $key)>{{ $label === 'qa' ? __('qa.nav.questions') : __($label === 'formula.plural' ? 'site.formula.plural' : ($label === 'oil.plural' ? 'site.oil.plural' : 'site.person.plural')) }}</option>
            @endforeach
        </select>
    </div>
    <div class="field">
        <label for="section">{{ __('site.filters.section') }}</label>
        <select id="section" name="section">
            <option value="">{{ __('site.filters.all') }}</option>
            @foreach ($sections as $item)
                <option value="{{ $item->slug }}" @selected($sectionSlug === $item->slug)>{{ $item->name() }}</option>
            @endforeach
        </select>
    </div>
    <button class="btn btn-gold" type="submit">{{ __('site.actions.search') }}</button>
</form>

@if ($results['term'] === '')
    <p class="muted mt-3">{{ __('site.search.placeholder') }}</p>
@else
    <p class="muted mt-3">{{ __('site.search.results_for') }}: <strong class="gold">{{ $results['term'] }}</strong></p>

    @if (isset($results['questions']) && $results['questions']->isNotEmpty())
        <section class="mt-2">
            <div class="section-head"><h2>{{ __('qa.nav.questions') }}</h2></div>
            <div class="qa-list">
                @foreach ($results['questions'] as $question)
                    <x-questions.card :question="$question" />
                @endforeach
            </div>
        </section>
    @endif

    @if ($results['formulas']->isNotEmpty())
        <section class="mt-2">
            <div class="section-head"><h2>{{ __('site.formula.plural') }}</h2></div>
            <div class="grid grid-3">
                @foreach ($results['formulas'] as $formula)
                    <x-formula-card :formula="$formula" />
                @endforeach
            </div>
        </section>
    @endif

    @if ($results['oils']->isNotEmpty())
        <section class="mt-3">
            <div class="section-head"><h2>{{ __('site.oil.plural') }}</h2></div>
            <div class="grid grid-3">
                @foreach ($results['oils'] as $oil)
                    <x-oil-card :oil="$oil" />
                @endforeach
            </div>
        </section>
    @endif

    @if ($results['people']->isNotEmpty())
        <section class="mt-3">
            <div class="section-head"><h2>{{ __('site.person.plural') }}</h2></div>
            <div class="grid grid-3">
                @foreach ($results['people'] as $person)
                    <x-person-card :person="$person" />
                @endforeach
            </div>
        </section>
    @endif

    @if (! empty($results['alcohols']))
        <section class="mt-3">
            <div class="section-head"><h2>{{ __('site.alcohol.plural') }}</h2></div>
            <div class="row">
                @foreach ($results['alcohols'] as $alcohol)
                    <a class="chip chip-gold" href="{{ $alcohol['url'] }}">{{ $alcohol['title'] }}</a>
                @endforeach
            </div>
        </section>
    @endif

    @if ($results['houses']->isNotEmpty())
        <section class="mt-3">
            <div class="section-head"><h2>{{ __('site.house.plural') }}</h2></div>
            <div class="row">
                @foreach ($results['houses'] as $house)
                    <a class="chip chip-gold" href="{{ $house->url() }}">{{ $house->displayName() }}</a>
                @endforeach
            </div>
        </section>
    @endif

    @if ($results['questions']->isEmpty() && $results['formulas']->isEmpty() && $results['oils']->isEmpty() && $results['people']->isEmpty() && $results['houses']->isEmpty() && empty($results['alcohols']))
        <p class="muted">{{ __('site.search.nothing') }}</p>
    @endif
@endif
@endsection
