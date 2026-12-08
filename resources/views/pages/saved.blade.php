@extends('layouts.app')

@section('title', __('site.save.title'))

@section('content')
<div class="row-between">
    <div>
        <h1 style="margin-block-end:.2rem">{{ __('site.save.title') }}</h1>
        <p class="muted" style="margin:0">{{ __('site.save.lead') }}</p>
    </div>
</div>

<section class="mt-3">
    <div class="section-head"><h2>{{ __('site.formula.plural') }}</h2></div>
    @if ($formulas->isEmpty())
        <p class="muted small">{{ __('site.save.empty_formulas') }}</p>
    @else
        <div class="grid grid-3">
            @foreach ($formulas as $formula)
                <x-formula-card :formula="$formula" />
            @endforeach
        </div>
    @endif
</section>

<section class="mt-4">
    <div class="section-head"><h2>{{ __('qa.index.title') }}</h2></div>
    @if ($questions->isEmpty())
        <p class="muted small">{{ __('site.save.empty_questions') }}</p>
    @else
        <div class="stack">
            @foreach ($questions as $question)
                <article class="card">
                    <h3 class="formula-title" style="margin:0"><a href="{{ $question->url() }}">{{ $question->title }}</a></h3>
                    <p class="small muted" style="margin:.3rem 0 0">{{ \Illuminate\Support\Str::limit($question->body, 140) }}</p>
                </article>
            @endforeach
        </div>
    @endif
</section>
@endsection
