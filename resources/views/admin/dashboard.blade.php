@extends('layouts.admin')

@section('title', __('site.admin.title'))

@section('admin')
<div class="grid grid-4">
    <a class="stat" href="{{ route('admin.questions.index') }}"><b>{{ number_format($questionCount) }}</b><span>{{ __('site.admin.questions') }}</span></a>
    <a class="stat" href="{{ route('admin.questions.index') }}"><b>{{ number_format($answerCount) }}</b><span>{{ __('site.admin.answers_word') }}</span></a>
    <div class="stat"><b>{{ $pendingFormulas }}</b><span>{{ __('site.admin.pending') }}</span></div>
    <div class="stat"><b>{{ $openReports }}</b><span>{{ __('site.admin.open_reports') }}</span></div>
    <div class="stat"><b>{{ $hiddenReviews }}</b><span>{{ __('site.admin.reviews') }}</span></div>
    <div class="stat"><b>{{ $bannedUsers }}</b><span>{{ __('site.admin.banned') }}</span></div>
</div>

<div class="grid grid-4 mt-2">
    <div class="stat"><b>{{ number_format($stats['formulas']) }}</b><span>{{ __('site.home.stats_formulas') }}</span></div>
    <div class="stat"><b>{{ number_format($stats['oils']) }}</b><span>{{ __('site.home.stats_oils') }}</span></div>
    <div class="stat"><b>{{ number_format($stats['contributors']) }}</b><span>{{ __('site.home.stats_contributors') }}</span></div>
    <div class="stat"><b>{{ number_format($stats['reviews']) }}</b><span>{{ __('site.home.stats_reviews') }}</span></div>
</div>

<section class="mt-4">
    <div class="section-head">
        <h2>{{ __('site.admin.pending') }}</h2>
        <a class="small" href="{{ route('admin.formulas.index') }}">{{ __('site.actions.see_all') }}</a>
    </div>
    <div class="card">
        @forelse ($latestPending as $formula)
            <div class="row-between" style="padding-block:.4rem">
                <a href="{{ $formula->url() }}">{{ $formula->title }}</a>
                <span class="tiny muted">{{ $formula->author?->name }} · {{ $formula->created_at?->diffForHumans() }}</span>
            </div>
        @empty
            <p class="small muted" style="margin:0">{{ __('site.admin.no_pending') }}</p>
        @endforelse
    </div>
</section>

<section class="mt-4">
    <div class="section-head"><h2>{{ __('site.admin.users') }}</h2></div>
    <div class="card">
        @foreach ($latestUsers as $user)
            <div class="row-between" style="padding-block:.35rem">
                <a href="{{ $user->url() }}">{{ $user->name }}</a>
                <span class="tiny muted">{{ '@'.$user->username }} · {{ $user->created_at?->diffForHumans() }}</span>
            </div>
        @endforeach
    </div>
</section>
@endsection
