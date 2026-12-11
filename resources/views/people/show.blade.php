@extends('layouts.app')

@section('title', $person->name)

@section('content')
<div class="card">
    <div class="row" style="gap:1rem">
        <x-avatar :user="$person" large />
        <div>
            <h1 style="margin:0">{{ $person->name }}</h1>
            <div class="small muted">{{ '@'.$person->username }}</div>
        </div>
    </div>

    <div class="row mt-3">
        <span class="chip chip-gold">{{ __('site.person.reputation') }} {{ $person->reputation }}</span>
        <span class="chip">{{ __('site.person.tiers.'.$person->tier()) }}</span>
        <span class="chip">{{ $person->published_formulas_count }} {{ __('site.person.formulas_count') }}</span>
        <span class="chip">{{ $person->reviews_count }} {{ __('site.review.plural') }}</span>
        <span class="chip">{{ $person->followers_count }} {{ __('site.person.followers') }}</span>
        <span class="chip">{{ $person->following_count }} {{ __('site.person.following') }}</span>
        <span class="chip">{{ $person->questions_count }} {{ __('qa.person.questions') }}</span>
        <span class="chip">{{ $person->answers_count }} {{ __('qa.person.answers') }}</span>
        @if ($person->accepted_answers_count > 0)
            <span class="chip chip-ok">{{ $person->accepted_answers_count }} {{ __('qa.person.accepted') }}</span>
        @endif
        @if ($person->rating_count > 0)
            <x-stars :value="$person->rating_avg" :count="$person->rating_count" />
        @endif
    </div>

    @if ($person->badges->isNotEmpty())
        <div class="row mt-2" style="gap:.4rem">
            @foreach ($person->badges as $badge)
                <x-badge-pill :badge="$badge" />
            @endforeach
        </div>
    @endif

    @if ($person->bio)
        <p class="prose mt-2" dir="auto">{{ $person->bio }}</p>
    @endif
    @if ($person->is_community_account)
        <p class="tiny mt-2"><span class="chip chip-soft">{{ __('site.community_account.chip') }}</span></p>
    @endif

    <div class="mt-2 row" style="gap:.5rem"><x-follow-button :user="$person" /><x-share :title="$person->name" /></div>

    <div class="tiny muted mt-2">{{ __('site.person.joined') }} {{ $person->created_at?->isoFormat('LL') }}</div>
</div>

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

<section class="mt-4">
    <div class="section-head"><h2>{{ __('site.person.questions_asked') }}</h2></div>
    @if ($questions->isEmpty())
        <p class="small muted">{{ __('site.person.no_questions_yet') }}</p>
    @else
        <div class="stack">
            @foreach ($questions as $question)
                <article class="card">
                    <h3 class="formula-title" style="margin:0"><a href="{{ $question->url() }}">{{ $question->title }}</a></h3>
                    <div class="row small muted mt-1" style="gap:.7rem">
                        <span>{{ $question->answers_count }} {{ __('qa.person.answers') }}</span>
                        <span>{{ $question->votes_count }} {{ __('site.person.votes') }}</span>
                        <span>{{ $question->created_at?->isoFormat('LL') }}</span>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</section>

<section class="mt-4">
    <div class="section-head"><h2>{{ __('site.person.answers_given') }}</h2></div>
    @if ($answers->isEmpty())
        <p class="small muted">{{ __('qa.show.no_answers') }}</p>
    @else
        <div class="stack">
            @foreach ($answers as $answer)
                <article class="card">
                    <div class="small muted">{{ __('site.person.answered_on') }} <a href="{{ $answer->question?->url() }}">{{ $answer->question?->title }}</a></div>
                    <p class="prose small mt-1" style="margin:0" dir="auto">{{ \Illuminate\Support\Str::limit($answer->body, 220) }}</p>
                </article>
            @endforeach
        </div>
    @endif
</section>

<section class="mt-4">
    <div class="section-head"><h2>{{ __('site.person.reviews_on_work') }}</h2></div>
    <div class="card">
        @forelse ($received as $review)
            <div class="review">
                <div class="review-head">
                    <x-avatar :user="$review->user" />
                    <span class="small">{{ $review->user->name }}</span>
                    <x-stars :value="$review->rating" />
                    <span class="tiny muted"><span class="dir-arrow"><x-icon name="chevron" :size="11" /></span> <a href="{{ $review->targetUrl() }}">{{ $review->targetLabel() }}</a></span>
                </div>
                @if ($review->body)
                    <div class="review-body prose" dir="auto">{{ \Illuminate\Support\Str::limit($review->body, 200) }}</div>
                @endif
            </div>
        @empty
            <p class="small muted" style="margin:0">{{ __('site.review.empty') }}</p>
        @endforelse
    </div>
</section>

@auth
    @if ((int) auth()->id() === (int) $person->id)
        <section class="mt-4">
            <div class="section-head"><h2>{{ __('site.account.delete_title') }}</h2></div>
            <div class="card">
                <p class="small" dir="auto">{{ __('site.account.delete_lead') }}</p>
                <form method="post" action="{{ route('account.delete') }}">
                    @csrf
                    <label class="small" for="account-password">{{ __('site.account.password') }}</label>
                    <input id="account-password" type="password" name="password" required autocomplete="current-password">
                    @error('password')
                        <p class="tiny" style="color:#b3261e">{{ $message }}</p>
                    @enderror
                    <label class="small" style="display:block;margin-block:.7rem">
                        <input type="checkbox" name="confirm_deletion" value="1" required>
                        {{ __('site.account.delete_confirm') }}
                    </label>
                    @error('confirm_deletion')
                        <p class="tiny" style="color:#b3261e">{{ $message }}</p>
                    @enderror
                    <button class="btn btn-plain btn-sm" type="submit">{{ __('site.account.delete_button') }}</button>
                </form>
            </div>
        </section>
    @endif
@endauth
@endsection
