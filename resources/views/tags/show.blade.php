@extends('layouts.app')

@section('title', __('qa.tags.show_title', ['tag' => $tag->name()]))

@section('content')
<h1>{{ __('qa.tags.show_title', ['tag' => $tag->name()]) }}</h1>
<p class="muted">{{ __('qa.tags.show_lead', ['tag' => $tag->name()]) }}</p>

<div class="qa-list mt-3">
    @forelse ($questions as $question)
        <x-questions.card :question="$question" />
    @empty
        <p class="muted">{{ __('qa.index.empty') }}</p>
    @endforelse
</div>

<x-pagination :paginator="$questions" />
@endsection
