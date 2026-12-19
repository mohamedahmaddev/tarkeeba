@extends('layouts.admin')

@section('title', __('site.admin.add_question'))

@section('admin')
@if ($errors->any())
    <div class="notice notice-soft">
        @foreach ($errors->all() as $error)
            <div style="white-space:pre-line">{{ $error }}</div>
        @endforeach
    </div>
@endif

<p class="small muted" style="max-width:70ch">{{ __('site.admin.questions_intro') }}</p>

<form class="card mt-3" method="post" action="{{ route('admin.questions.store') }}">
    @csrf

    <div class="field">
        <label for="title">{{ __('site.admin.question_title') }}</label>
        <input id="title" name="title" required minlength="10" maxlength="200" value="{{ old('title') }}" dir="auto">
    </div>

    <div class="field">
        <label for="body">{{ __('site.admin.question_body') }}</label>
        <textarea id="body" name="body" rows="3" maxlength="4000" dir="auto">{{ old('body') }}</textarea>
        <div class="tiny muted">{{ __('site.admin.question_body_hint') }}</div>
    </div>

    <div class="field">
        <label for="answers">{{ __('site.admin.answers_label') }}</label>
        <textarea id="answers" name="answers" rows="5" maxlength="8000" dir="auto" placeholder="{{ __('site.admin.answers_placeholder') }}">{{ old('answers') }}</textarea>
        <div class="tiny muted">{{ __('site.admin.answers_hint') }}</div>
    </div>

    <div class="field">
        <label for="tags">{{ __('site.admin.tags_label') }}</label>
        <input id="tags" name="tags" maxlength="300" value="{{ old('tags') }}" dir="auto" placeholder="{{ __('site.admin.tags_placeholder') }}">
    </div>

    <div class="field">
        <label for="source_url">{{ __('site.admin.source_url') }}</label>
        <input id="source_url" name="source_url" maxlength="500" value="{{ old('source_url') }}" placeholder="https://">
        <div class="tiny muted">{{ __('site.admin.source_url_hint') }}</div>
    </div>

    <div class="field">
        <label for="source_label">{{ __('site.admin.source_label') }}</label>
        <input id="source_label" name="source_label" maxlength="200" value="{{ old('source_label') }}" dir="auto">
    </div>

    <div class="row" style="gap:.75rem;flex-wrap:wrap">
        <div class="field" style="flex:1;min-width:14rem">
            <label for="licence">{{ __('site.admin.licence') }}</label>
            <select id="licence" name="licence" required>
                @foreach ($licences as $licence)
                    <option value="{{ $licence }}" @selected(old('licence', 'all-rights-reserved') === $licence)>{{ $licence }}</option>
                @endforeach
            </select>
        </div>
        <div class="field" style="flex:1;min-width:14rem">
            <label for="wording">{{ __('site.admin.wording') }}</label>
            <select id="wording" name="wording" required>
                <option value="paraphrase" @selected(old('wording', 'paraphrase') === 'paraphrase')>{{ __('site.admin.wording_paraphrase') }}</option>
                <option value="verbatim" @selected(old('wording') === 'verbatim')>{{ __('site.admin.wording_verbatim') }}</option>
            </select>
        </div>
    </div>

    <div class="field">
        <label for="safety_answer">{{ __('site.admin.safety_answer') }}</label>
        <textarea id="safety_answer" name="safety_answer" rows="2" maxlength="2000" dir="auto">{{ old('safety_answer') }}</textarea>
        <div class="tiny muted">{{ __('site.admin.safety_hint') }}</div>
    </div>

    <div class="row" style="gap:.5rem">
        <button class="btn btn-gold" type="submit">{{ __('site.admin.add_question') }}</button>
        <a class="btn btn-plain" href="{{ route('admin.questions.index') }}">{{ __('site.actions.cancel') }}</a>
    </div>
</form>
@endsection
