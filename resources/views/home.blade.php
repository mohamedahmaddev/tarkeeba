@extends('layouts.app')

@section('title', __('site.home.hero_title'))

@section('content')
<section class="hero">
    <div class="hero-panel">
        <span class="hero-eyebrow"><x-icon name="spark" :size="14" /> {{ app()->getLocale() === 'en' ? config('site.tagline_en') : config('site.tagline_ar') }}</span>
        <h1 class="hero-title">{{ __('site.home.hero_title') }}</h1>
        <p class="hero-sub">{{ __('site.home.hero_sub') }}</p>
        <div class="hero-actions">
            <a class="btn btn-gold" href="{{ route('questions.index') }}"><x-icon name="question" :size="16" /> {{ __('qa.index.title') }}</a>
            <a class="btn btn-ghost" href="{{ auth()->check() ? route('questions.create') : route('register') }}"><x-icon name="plus" :size="16" /> {{ __('qa.nav.ask') }}</a>
            <a class="btn btn-plain" href="{{ route('formulas.index') }}">{{ __('site.home.cta_browse') }}</a>
        </div>

        @inject('settings', \App\Services\Settings::class)
        @if ($settings->on('home_stats'))
        <div class="stats">
            <div class="stat"><b>{{ number_format($stats['questions']) }}</b><span>{{ __('qa.index.stat_questions') }}</span></div>
            <div class="stat"><b>{{ number_format($stats['answers']) }}</b><span>{{ __('qa.index.stat_answers') }}</span></div>
            <div class="stat"><b>{{ number_format($stats['formulas']) }}</b><span>{{ __('site.home.stats_formulas') }}</span></div>
            <div class="stat"><b>{{ number_format($stats['oils']) }}</b><span>{{ __('site.home.stats_oils') }}</span></div>
            <div class="stat"><b>{{ number_format($stats['contributors']) }}</b><span>{{ __('site.home.stats_contributors') }}</span></div>
            <div class="stat"><b>{{ number_format($stats['reviews']) }}</b><span>{{ __('site.home.stats_reviews') }}</span></div>
        </div>
        @endif
    </div>

    <aside class="hero-aside">
        @foreach ([1, 2, 3] as $step)
            <div class="step-card">
                <span class="step-num">{{ $step }}</span>
                <h3>{{ __('site.home.how_'.$step.'_title') }}</h3>
                <p>{{ __('site.home.how_'.$step.'_body') }}</p>
            </div>
        @endforeach
    </aside>
</section>

@include('partials.materials')

@if (($questions ?? collect())->isNotEmpty())
    <section class="mt-3">
        <div class="section-head">
            <h2>{{ __('qa.index.title') }}</h2>
            <a class="small" href="{{ route('questions.index') }}">{{ __('site.actions.see_all') }} <x-icon name="chevron" :size="14" /></a>
        </div>
        <div class="qa-list">
            @foreach ($questions as $question)
                <x-questions.card :question="$question" />
            @endforeach
        </div>
    </section>
@endif

@if ($featured->isNotEmpty())
    <section class="mt-2">
        <div class="section-head">
            <h2>{{ __('site.home.featured') }}</h2>
            <a class="small" href="{{ route('formulas.index') }}">{{ __('site.actions.see_all') }}</a>
        </div>
        <div class="grid grid-3">
            @foreach ($featured as $formula)
                <x-formula-card :formula="$formula" />
            @endforeach
        </div>
    </section>
@endif

<section class="mt-4">
    <div class="section-head">
        <h2>{{ __('site.home.sections') }}</h2>
        <a class="small" href="{{ route('sections.index') }}">{{ __('site.actions.see_all') }}</a>
    </div>
    <div class="grid grid-3">
        @foreach ($sections as $section)
            <a class="tile" href="{{ $section->url() }}">
                <x-section-badge :section="$section" />
                <div class="tile-name">{{ $section->name() }}</div>
                <p class="tile-desc">{{ $section->description() }}</p>
                <div class="tile-subs">
                    @foreach ($section->children as $child)
                        <span class="chip">{{ $child->name() }}</span>
                    @endforeach
                </div>
            </a>
        @endforeach
    </div>
</section>

<section class="mt-4">
    <div class="section-head">
        <h2>{{ __('site.home.latest') }}</h2>
        <a class="small" href="{{ route('formulas.index') }}">{{ __('site.actions.see_all') }}</a>
    </div>
    <div class="grid grid-3">
        @foreach ($latest as $formula)
            <x-formula-card :formula="$formula" />
        @endforeach
    </div>
</section>

<div class="grid grid-2 mt-4">
    <section>
        <div class="section-head">
            <h2>{{ __('site.home.top_oils') }}</h2>
            <a class="small" href="{{ route('oils.index') }}">{{ __('site.actions.see_all') }}</a>
        </div>
        <div class="grid">
            @foreach ($topOils as $oil)
                <x-oil-card :oil="$oil" />
            @endforeach
        </div>
    </section>

    <section>
        <div class="section-head">
            <h2>{{ __('site.home.contributors') }}</h2>
            <a class="small" href="{{ route('people.index') }}">{{ __('site.actions.see_all') }}</a>
        </div>
        <div class="grid">
            @foreach ($contributors as $person)
                <x-person-card :person="$person" />
            @endforeach
        </div>
    </section>
</div>

<section class="mt-4">
    <div class="section-head"><h2>{{ __('site.home.reviews') }}</h2></div>
    <div class="card">
        @foreach ($recentReviews as $review)
            <div class="review">
                <div class="review-head">
                    <x-avatar :user="$review->user" />
                    <a href="{{ $review->user->url() }}" class="small">{{ $review->user->name }}</a>
                    <x-stars :value="$review->rating" />
                    <span class="tiny muted"><span class="dir-arrow"><x-icon name="chevron" :size="11" /></span> <a href="{{ $review->targetUrl() }}">{{ $review->targetLabel() }}</a></span>
                </div>
                @if ($review->body)
                    <div class="review-body prose" dir="auto">{{ \Illuminate\Support\Str::limit($review->body, 220) }}</div>
                @endif
            </div>
        @endforeach
    </div>
</section>


@endsection
