@extends('layouts.app')

@section('title', __('qa.index.title'))

@section('content')
<div class="row-between">
    <div>
        <h1 style="margin-block-end:.2rem">{{ __('qa.index.title') }}</h1>
        <p class="muted" style="margin:0">{{ __('qa.index.lead') }}</p>
        @inject('settings', \App\Services\Settings::class)
        @if ($settings->on('questions_safety_line'))
            <p class="small muted mt-2" style="margin:0;max-width:70ch">{{ __('site.safety.ratios_body') }}</p>
        @endif
    </div>
    @auth
        <a class="btn btn-gold" href="{{ route('questions.create') }}"><x-icon name="plus" :size="16" /> {{ __('qa.nav.ask') }}</a>
    @else
        <a class="btn btn-gold" href="{{ route('login') }}">{{ __('qa.nav.ask') }}</a>
    @endauth
</div>

@if ($settings->on('questions_stats'))
    <div class="qa-stats mt-2">
        <div class="qa-stat-box"><strong>{{ number_format($stats['questions']) }}</strong><span>{{ __('qa.index.stat_questions') }}</span></div>
        <div class="qa-stat-box"><strong>{{ number_format($stats['answers']) }}</strong><span>{{ __('qa.index.stat_answers') }}</span></div>
        <div class="qa-stat-box"><strong>{{ number_format($stats['answered']) }}</strong><span>{{ __('qa.index.stat_answered') }}</span></div>
    </div>
@endif

<form class="filter-bar mt-3" method="get" action="{{ route('questions.index') }}">
    <div class="field" style="flex:3 1 240px">
        <label for="q">{{ __('site.filters.q') }}</label>
        <input id="q" type="search" name="q" value="{{ $term }}">
    </div>
    <div class="field">
        <label for="sort">{{ __('qa.index.sort') }}</label>
        <select id="sort" name="sort">
            @foreach (['newest' => 'sort_newest', 'votes' => 'sort_votes', 'active' => 'sort_active', 'unanswered' => 'sort_unanswered'] as $key => $label)
                <option value="{{ $key }}" @selected($sort === $key)>{{ __('qa.index.'.$label) }}</option>
            @endforeach
        </select>
    </div>
    @if ($activeTag)
        <input type="hidden" name="tag" value="{{ $activeTag->slug }}">
    @endif
    <button class="btn btn-ghost" type="submit"><x-icon name="filter" :size="15" /> {{ __('site.actions.filter') }}</button>
</form>

@if ($activeTag)
    <p class="mt-2">{{ __('qa.index.tagged') }} <x-tag-chip :tag="$activeTag" />
        <a class="tiny" href="{{ route('questions.index') }}">{{ __('qa.index.clear_tag') }}</a>
    </p>
@endif

<div class="qa-list mt-2">
    @forelse ($questions as $question)
        <x-questions.card :question="$question" />
    @empty
        <p class="muted">{{ __('qa.index.empty') }}</p>
    @endforelse
</div>

<x-pagination :paginator="$questions" />

<section class="mt-4">
    <div class="section-head"><h2>{{ __('qa.tags.title') }}</h2></div>
    <div class="row" style="gap:.4rem">
        @foreach ($tags as $tag)
            <x-tag-chip :tag="$tag" />
        @endforeach
    </div>
</section>

<section class="mt-4">
    <div class="section-head"><h2>{{ __('codes.title') }}</h2></div>
    <p class="small" style="margin:0" dir="auto">{{ __('codes.lead') }}</p>
    <div class="row mt-2" style="gap:.5rem;flex-wrap:wrap">
        <a class="btn btn-plain btn-sm" href="{{ route('codes.index') }}">{{ __('codes.labels.all') }}</a>
        <a class="btn btn-plain btn-sm" href="{{ route('guide.troubleshooting') }}">{{ __('codes.labels.guide') }}</a>
    </div>
</section>
@endsection
