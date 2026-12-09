@extends('layouts.app')

@section('title', $alcohol->name())

@section('content')
@php
    $morph = $alcohol->getMorphClass();
    $statusChip = ['recommended' => 'chip-ok', 'works' => 'chip-gold', 'avoid' => 'chip-danger', 'forbidden' => 'chip-danger'];
@endphp

<div class="row-between" style="gap:.75rem;flex-wrap:wrap;align-items:flex-start">
    <div>
        <a class="tiny muted" href="{{ route('alcohols.index') }}">← {{ __('site.alcohol.social.back') }}</a>
        <h1 style="margin-block:.15rem">{{ $alcohol->name() }}</h1>
        <p class="small muted" style="margin:0">
            {{ __('site.alcohol.strength') }}: <bdi>{{ $alcohol->strength ?: __('site.alcohol.brands.unknown') }}</bdi>
        </p>
    </div>
    @if ($kind === 'type')
        <span class="chip {{ $statusChip[$alcohol->status] ?? 'chip' }}">{{ __('site.alcohol.status.'.$alcohol->status) }}</span>
    @endif
</div>

<p dir="auto" class="mt-2">{{ $alcohol->summary() }}</p>

@if ($kind === 'type' && $alcohol->report())
    <p class="small muted" dir="auto">{{ $alcohol->report() }}</p>
@endif

@if ($kind === 'type' && $alcohol->source_note)
    <p class="tiny muted">{{ __('site.alcohol.source') }}: {{ $alcohol->source_note }}</p>
@endif

<div class="row mt-3" style="gap:.6rem;align-items:center;flex-wrap:wrap">
    <x-stars :value="$alcohol->rating_avg" :count="$alcohol->rating_count" />
    <span class="tiny muted">{{ __('site.alcohol.social.rate_hint') }}</span>
</div>

<x-review-list :reviews="$reviews" :empty="__('site.alcohol.social.no_reviews')" />
<x-review-form :target-type="$morph" :target-id="$alcohol->id" :review="$myReview" />

<x-comments
    :commentable="$alcohol"
    :comments="$comments"
    :title="__('site.alcohol.social.comments')" />

<section class="mt-4">
    <div class="section-head">
        <h2>{{ __('site.alcohol.social.questions') }} <span class="muted">({{ $questions->count() }})</span></h2>
        <a class="btn btn-gold btn-sm" href="{{ $askUrl }}">{{ __('site.alcohol.social.ask') }}</a>
    </div>

    @forelse ($questions as $question)
        <article class="card mt-2">
            <h3 style="margin:0 0 .3rem"><a href="{{ $question->url() }}">{{ $question->title }}</a></h3>
            <p class="small muted" style="margin-block-end:.4rem">{{ $question->excerpt(200) }}</p>

            @if ($question->source_url)
                <p class="tiny muted" style="margin-block-end:.5rem" dir="auto">
                    {{ __('qa.show.source') }}:
                    <a href="{{ $question->source_url }}" target="_blank" rel="nofollow noopener">{{ $question->source_label ?: parse_url($question->source_url, PHP_URL_HOST) }}</a>@if ($question->published_at)
                        · {{ __('qa.show.published') }} {{ \Illuminate\Support\Carbon::parse($question->published_at)->translatedFormat('j F Y') }}@endif
                </p>
            @endif

            @foreach ($question->answers->take(3) as $answer)
                <div class="alcohol-answer">
                    <div class="comment-meta">
                        <x-author-line :user="$answer->user" :date="$answer->created_at" />
                        @if ($answer->is_accepted)
                            <span class="chip chip-ok tiny">{{ __('qa.show.accepted') }}</span>
                        @endif
                    </div>
                    <div class="comment-body" dir="auto">{!! nl2br(e($answer->excerpt(500))) !!}</div>

                    @if ($answer->comments->isNotEmpty())
                        <ul class="comment-list comment-replies">
                            @foreach ($answer->comments as $reply)
                                <li class="comment" id="comment-{{ $reply->id }}">
                                    <div class="comment-meta">
                                        <x-author-line :user="$reply->user" :date="$reply->created_at" />
                                    </div>
                                    <div class="comment-body" dir="auto">{!! nl2br(e($reply->body)) !!}</div>
                                </li>
                            @endforeach
                        </ul>
                    @endif

                    <a class="tiny" href="{{ $question->url() }}#comments-answer-{{ $answer->id }}">
                        {{ __('site.alcohol.social.answer_reply') }}
                    </a>
                </div>
            @endforeach

            <p class="tiny muted" style="margin-block:.5rem 0">
                <a href="{{ $question->url() }}">{{ __('qa.show.answers') }} ({{ $question->answers_count }})</a>
            </p>
        </article>
    @empty
        <p class="small muted mt-2">{{ __('site.alcohol.social.no_questions') }}</p>
    @endforelse
</section>
@endsection
