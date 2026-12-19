@extends('layouts.admin')

@section('title', __('site.admin.questions'))

@section('admin')
@if (session('status'))
    <div class="notice notice-soft" style="white-space:pre-line">{{ session('status') }}</div>
@endif
@if ($errors->any())
    <div class="notice notice-soft">
        @foreach ($errors->all() as $error)
            <div>{{ $error }}</div>
        @endforeach
    </div>
@endif

<div class="row" style="gap:1rem;flex-wrap:wrap">
    <div class="stat"><b>{{ number_format($totals['questions']) }}</b><span>{{ __('site.admin.questions') }}</span></div>
    <div class="stat"><b>{{ number_format($totals['answers']) }}</b><span>{{ __('site.admin.answers_word') }}</span></div>
    <div class="stat"><b>{{ number_format($totals['unanswered']) }}</b><span>{{ __('site.admin.unanswered') }}</span></div>
</div>

<div class="section-head mt-3">
    <h2>{{ __('site.admin.add_question') }}</h2>
    <a class="btn btn-gold" href="{{ route('admin.questions.create') }}">{{ __('site.admin.add_question') }}</a>
</div>
<p class="small muted" style="max-width:70ch">{{ __('site.admin.questions_intro') }}</p>

<div class="card mt-3">
    <h3>{{ __('site.admin.import_paste') }}</h3>
    <p class="small muted" style="max-width:70ch">{{ __('site.admin.import_hint') }}</p>
    <form method="post" action="{{ route('admin.questions.import') }}">
        @csrf
        <div class="field">
            <textarea name="paste" rows="9" dir="auto" required maxlength="200000" placeholder="{{ __('site.admin.import_placeholder') }}">{{ old('paste', $paste ?? '') }}</textarea>
        </div>
        <div class="row" style="gap:.5rem;flex-wrap:wrap">
            <button class="btn" type="submit" name="mode" value="preview">{{ __('site.admin.preview') }}</button>
            <button class="btn btn-gold" type="submit" name="mode" value="run">{{ __('site.admin.import_now') }}</button>
        </div>
    </form>

    @isset($preview)
        <div class="notice notice-soft mt-3" style="white-space:pre-line">
            <b>{{ __('site.admin.preview_title') }}</b>
            {{ $preview['report']->created }} {{ __('site.admin.qa_created_short') }} ·
            {{ $preview['report']->updated + $preview['report']->unchanged }} {{ __('site.admin.qa_updated_short') }} ·
            {{ $preview['report']->rejected }} {{ __('site.admin.qa_rejected_short') }} ·
            {{ $preview['report']->answersCreated }} {{ __('site.admin.qa_answers_created_short') }}
            @if ($preview['titles'] !== [])
                @foreach ($preview['titles'] as $title)
                    <div>— {{ $title }}</div>
                @endforeach
            @endif
            @foreach ($preview['errors'] as $error)
                <div>⚠ {{ $error }}</div>
            @endforeach
            @foreach (array_slice($preview['report']->problems, 0, 10) as $problem)
                <div>⚠ {{ $problem }}</div>
            @endforeach
        </div>
        <p class="small muted">{{ __('site.admin.preview_note') }}</p>
    @endisset
</div>

<form class="row mt-3" method="get" action="{{ route('admin.questions.index') }}" style="gap:.5rem;flex-wrap:wrap">
    <input name="q" value="{{ $search }}" placeholder="{{ __('site.admin.search_questions') }}" maxlength="120" style="min-width:16rem">
    <label class="tiny"><input type="checkbox" name="unanswered" value="1" @checked($unanswered)> {{ __('site.admin.unanswered') }}</label>
    <button class="btn" type="submit">{{ __('site.actions.search') }}</button>
</form>

@forelse ($questions as $question)
    <div class="card mt-2">
        <div class="row" style="gap:.75rem;flex-wrap:wrap;align-items:baseline">
            <a href="{{ route('questions.show', $question) }}" target="_blank" rel="noopener" style="font-weight:600">{{ $question->title }}</a>
            <span class="tiny muted">{{ $question->answers_count }} {{ __('site.admin.answers_word') }}</span>
            <span class="tiny muted">{{ $question->source_label }}</span>
            <span class="tiny muted">{{ $question->created_at?->format('Y-m-d H:i') }}</span>
            @if ($question->import_batch)
                <span class="tiny muted">batch: {{ $question->import_batch }}</span>
            @endif
        </div>

        <p class="small muted" style="margin:.35rem 0 .6rem">{{ \Illuminate\Support\Str::limit($question->body, 180) }}</p>

        <form method="post" action="{{ route('admin.questions.answers.store', $question) }}" class="row" style="gap:.5rem;flex-wrap:wrap;align-items:flex-start">
            @csrf
            <textarea name="body" rows="2" dir="auto" required minlength="2" maxlength="4000" placeholder="{{ __('site.admin.add_answer') }}" style="flex:1;min-width:18rem"></textarea>
            <button class="btn" type="submit">{{ __('site.actions.add') }}</button>
        </form>

        <form method="post" action="{{ route('admin.questions.destroy', $question) }}" onsubmit="return confirm('{{ __('site.admin.delete_question_confirm') }}')" class="mt-2">
            @csrf @method('delete')
            <button class="btn btn-danger btn-sm" type="submit">{{ __('site.actions.delete') }}</button>
        </form>
    </div>
@empty
    <p class="muted mt-3">{{ __('site.admin.no_questions') }}</p>
@endforelse

{{ $questions->links() }}
@endsection
