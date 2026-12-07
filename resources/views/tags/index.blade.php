@extends('layouts.app')

@section('title', __('qa.tags.title'))

@section('content')
<h1>{{ __('qa.tags.title') }}</h1>
<p class="muted">{{ __('qa.tags.lead') }}</p>

@if ($tags->isEmpty())
    <p class="muted mt-3">{{ __('qa.tags.empty') }}</p>
@else
    <div class="tag-cloud mt-3">
        @foreach ($tags as $tag)
            <a class="tag-card" href="{{ $tag->url() }}">
                <span class="tag-name" dir="auto"><x-icon name="tag" :size="14" /> {{ $tag->name() }}</span>
                <span class="tiny muted">{{ __('qa.tags.count', ['count' => $tag->questions_count]) }}</span>
            </a>
        @endforeach
    </div>
@endif
@endsection
