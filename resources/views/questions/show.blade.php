@extends('layouts.app')

@section('title', $question->title)

@section('content')
<article class="qa-question">
    <h1>{{ $question->title }}</h1>

    <div class="row-between qa-meta">
        <div class="row" style="gap:.5rem">
            <x-author-line :user="$question->user" :date="$question->created_at" :label="__('qa.show.asked')" />
        </div>
        <div class="row tiny muted" style="gap:.75rem">
            <span class="row" style="gap:.25rem"><x-icon name="eye" :size="14" /> {{ $question->views }}</span>
            <span class="row" style="gap:.25rem"><x-icon name="message" :size="14" /> {{ $question->answers_count }}</span>
        </div>
    </div>

    @if ($question->duplicateOf)
        <div class="notice notice-soft dup-notice">
            <x-icon name="alert" :size="16" />
            <span>{{ __('qa.duplicate.notice') }}
                <a href="{{ $question->duplicateOf->url() }}">{{ $question->duplicateOf->title }}</a></span>
        </div>
    @endif

    @if ($question->is_seeded && ! $question->import_batch)
        <div class="notice notice-soft"><x-icon name="alert" :size="16" /><span>{{ __('qa.show.sample_notice') }}</span></div>
    @endif

    <div class="qa-body">
        <x-vote-box :votable="$question" type="question" :my-vote="$myQuestionVote" />
        <div class="qa-body-text">
            <div class="prose" dir="auto">{!! nl2br(e($question->body)) !!}</div>

            @if ($question->hasDetails())
                <dl class="qa-details">
                    @foreach (\App\Models\Question::DETAIL_KEYS as $detailKey)
                        @if ($question->detail($detailKey))
                            <div class="qa-detail">
                                <dt>{{ __('qa.details.'.$detailKey) }}</dt>
                                <dd dir="auto">{{ $question->detail($detailKey) }}</dd>
                            </div>
                        @endif
                    @endforeach
                </dl>
            @endif

            @if ($question->formula)
                <div class="attached-formula">
                    <span class="tiny muted">{{ __('qa.show.attach_formula') }}</span>
                    <a href="{{ $question->formula->url() }}" class="row" style="gap:.35rem">
                        <x-icon name="flask" :size="15" /> {{ $question->formula->title }}
                    </a>
                </div>
            @endif

            <div class="row" style="gap:.4rem;margin-block-start:.75rem">
                @foreach ($question->tags as $tag)
                    <x-tag-chip :tag="$tag" />
                @endforeach
            </div>

            @if ($subject = $question->alcoholSubject())
                <p class="tiny mt-2">
                    {{ __('site.alcohol.question.about') }}:
                    <a href="{{ $subject->url() }}">{{ $subject->name() }}</a>
                </p>
            @endif

            @if ($question->source_url)
                <p class="tiny muted mt-3" dir="auto">
                    {{ __('qa.show.source') }}:
                    <a href="{{ $question->source_url }}" target="_blank" rel="nofollow noopener">{{ $question->source_label ?: parse_url($question->source_url, PHP_URL_HOST) }}</a>@if ($question->published_at)
                        · {{ __('qa.show.published') }} {{ \Illuminate\Support\Carbon::parse($question->published_at)->translatedFormat('j F Y') }}@endif @if ($question->wording === 'paraphrase')
                        · {{ __('qa.show.rewritten') }}@endif
                </p>
            @endif

            @include('partials.report-button', ['type' => 'question', 'id' => $question->id])
            @include('partials.post-edit-links', ['type' => 'question', 'post' => $question])

            @if ($question->wording === 'quoted')
                <div class="notice notice-soft" dir="auto">
                    <x-icon name="message" :size="15" />
                    <span>{{ __('qa.show.quoted_notice', ['source' => $question->source_label ?: parse_url((string) $question->source_url, PHP_URL_HOST)]) }}</span>
                </div>
            @endif

            <x-comments :commentable="$question" :comments="$question->comments" />

            <div class="row tiny mt-2" style="gap:.75rem">
                <x-share :title="$question->title" :url="$question->url()" />
                <x-save-button type="question" :id="$question->id" />
                <x-question-follow-button :question="$question" />
                @if ($canClose && $question->duplicateOf)
                    <form method="post" action="{{ route('questions.unduplicate', $question->slug) }}">
                        @csrf @method('delete')
                        <button class="btn btn-plain btn-sm" type="submit">{{ __('qa.duplicate.unmark') }}</button>
                    </form>
                @endif
                @auth
                    @if ((int) auth()->id() === (int) $question->user_id || auth()->user()->isAdmin())
                        <a class="btn btn-plain btn-sm" href="{{ route('questions.edit', $question->slug) }}"><x-icon name="edit" :size="14" /> {{ __('site.actions.edit') }}</a>
                        <form method="post" action="{{ route('questions.destroy', $question->slug) }}" onsubmit="return confirm('{{ __('qa.show.delete_confirm') }}')">
                            @csrf @method('delete')
                            <button class="btn btn-plain btn-sm" type="submit"><x-icon name="trash" :size="14" /> {{ __('site.actions.delete') }}</button>
                        </form>
                    @endif
                @endauth
            </div>

            @if (app(\App\Http\Controllers\QuestionRetagController::class)->allowed(auth()->user(), $question))
                <a class="btn btn-plain btn-sm mt-2" href="{{ route('questions.retag.edit', $question) }}">{{ __('site.retag.title') }}</a>
            @endif

            @include('partials.duplicate-ballot')

            @if ($canClose && ! $question->duplicateOf && $duplicateCandidates->isNotEmpty())
                <form class="dup-form" method="post" action="{{ route('questions.duplicate', $question->slug) }}">
                    @csrf
                    <span class="tiny muted">{{ __('qa.duplicate.pick') }}</span>
                    <select name="canonical" required>
                        @foreach ($duplicateCandidates as $row)
                            <option value="{{ $row['question']->slug }}">{{ $row['question']->title }}</option>
                        @endforeach
                    </select>
                    <button class="btn btn-plain btn-sm" type="submit">{{ __('qa.duplicate.mark') }}</button>
                </form>
            @endif
        </div>
    </div>
</article>

@if ($safetyAnswers->isNotEmpty())
    @foreach ($safetyAnswers as $safety)
        <article class="card mt-3 safety-answer" id="safety-{{ $safety->id }}">
            <div class="notice notice-danger" style="margin-block-start:0">
                <x-icon name="alert" :size="18" />
                <strong>{{ __('qa.safety.heading') }}</strong>
            </div>
            <div class="prose mt-2" dir="auto">{!! nl2br(e($safety->body)) !!}</div>
            <p class="tiny muted" style="margin-block-end:0">{{ __('qa.safety.byline') }}</p>
        </article>
    @endforeach
@endif

<section class="mt-4">
    <div class="section-head">
        <h2>{{ __('qa.show.answers') }} <span class="muted">({{ $answers->count() + $safetyAnswers->count() }})</span></h2>
    </div>

    @forelse ($answers as $answer)
        <article class="qa-answer {{ $answer->is_accepted ? 'is-accepted' : '' }}" id="answer-{{ $answer->id }}">
            @if ($answer->is_accepted)
                <div class="accepted-banner">
                    <x-icon name="check-circle" :size="16" />
                    <span>{{ __('qa.show.accepted') }}</span>
                    @if ($question->acceptedFormula)
                        <span class="tiny muted">·
                            {{ __('qa.show.accepted_formula') }}
                            <a href="{{ $question->acceptedFormula->url() }}">{{ $question->acceptedFormula->title }}</a>
                        </span>
                    @endif
                </div>
            @endif
            <div class="qa-body">
                <x-vote-box :votable="$answer" type="answer" :my-vote="$myAnswerVotes[$answer->id] ?? 0" />
                <div class="qa-body-text">
                    <div class="prose" dir="auto">{!! nl2br(e($answer->body)) !!}</div>

                    @if ($answer->source_url && $answer->source_url !== $question->source_url)
                        <p class="tiny muted" dir="auto">
                            <a href="{{ $answer->source_url }}" target="_blank" rel="nofollow noopener">{{ __('qa.show.answer_source') }}</a>
                        </p>
                    @endif

                    @if ($answer->formula)
                        <div class="attached-formula">
                            <span class="tiny muted">{{ __('qa.show.attach_formula') }}</span>
                            <a href="{{ $answer->formula->url() }}" class="row" style="gap:.35rem">
                                <x-icon name="flask" :size="15" /> {{ $answer->formula->title }}
                            </a>
                        </div>
                    @endif

                    <div class="row-between mt-2">
                        <x-author-line :user="$answer->user" :date="$answer->created_at" />
                        <div class="row tiny" style="gap:.5rem">
                            @if ($answer->is_seeded && ! $answer->import_key)
                                <span class="chip chip-soft">sample</span>
                            @endif
                            @if ($answer->wording === 'quoted')
                                <span class="chip chip-soft" dir="auto">{{ __('qa.show.quoted_chip') }}</span>
                            @endif
                            @if ($canAccept)
                                <form method="post" action="{{ route('answers.accept', ['question' => $question->slug, 'answer' => $answer->id]) }}">
                                    @csrf
                                    <button class="btn btn-sm {{ $answer->is_accepted ? 'btn-ghost' : 'btn-gold' }}" type="submit">
                                        <x-icon name="check" :size="14" />
                                        {{ $answer->is_accepted ? __('qa.show.unaccept') : __('qa.show.accept') }}
                                    </button>
                                </form>
                            @endif
                            @auth
                                @if ((int) auth()->id() === (int) $answer->user_id || auth()->user()->isAdmin())
                                    <form method="post" action="{{ route('answers.destroy', $answer->id) }}" onsubmit="return confirm('{{ __('qa.show.delete_confirm') }}')">
                                        @csrf @method('delete')
                                        <button class="btn btn-plain btn-sm" type="submit"><x-icon name="trash" :size="13" /></button>
                                    </form>
                                @endif
                            @endauth
                        </div>
                    </div>

                    @include('partials.report-button', ['type' => 'answer', 'id' => $answer->id])
                    @include('partials.post-edit-links', ['type' => 'answer', 'post' => $answer])

                    <x-comments :commentable="$answer" :comments="$answer->comments" />
                </div>
            </div>
        </article>
    @empty
        @if ($safetyAnswers->isEmpty())
            <p class="muted">{{ __('qa.show.no_answers') }}</p>
        @endif
    @endforelse

    @if ($question->duplicateOf)
        <div class="notice notice-soft" id="answer-form">
            <x-icon name="alert" :size="16" />
            <span>{{ __('qa.duplicate.answers_here') }}
                <a href="{{ $question->duplicateOf->url() }}">{{ $question->duplicateOf->title }}</a></span>
        </div>
    @else
    <div class="card mt-3" id="answer-form">
        <h3>{{ __('qa.show.your_answer') }}</h3>
        <x-solvent-warning />
        @auth
            <form method="post" action="{{ route('answers.store', $question->slug) }}">
                @csrf
                <div class="field">
                    <textarea name="body" rows="6" required minlength="20" placeholder="{{ __('qa.show.answer_placeholder') }}">{{ old('body') }}</textarea>
                    @error('body') <div class="error">{{ $message }}</div> @enderror
                </div>
                <div class="field">
                    <label for="formula_slug">{{ __('qa.show.formula_pick') }}</label>
                    <input id="formula_slug" name="formula_slug" value="{{ old('formula_slug') }}" placeholder="slug">
                    <div class="tiny muted">{{ __('qa.show.attach_formula_hint') }}</div>
                </div>
                <button class="btn btn-gold" type="submit">{{ __('qa.show.post_answer') }}</button>
            </form>
        @else
            <p class="muted">{{ __('qa.show.login_to_answer') }}</p>
            <a class="btn btn-gold" href="{{ route('login') }}">{{ __('site.nav.login') }}</a>
        @endauth
    </div>
    @endif
</section>

@if ($related->isNotEmpty())
    <section class="mt-4">
        <div class="section-head"><h2>{{ __('qa.show.related') }}</h2></div>
        <div class="qa-list">
            @foreach ($related as $item)
                <x-questions.card :question="$item" />
            @endforeach
        </div>
    </section>
@endif
@endsection
