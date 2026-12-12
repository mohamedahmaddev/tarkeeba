@extends('layouts.app')
@section('title', __('site.post_edits.suggest'))
@section('content')
<h1>{{ __('site.post_edits.suggest') }}</h1>
<p>{{ __('site.post_edits.instructions') }}</p>
<form class="card stack" method="post" action="{{ route('post-edits.store', [$type, $post->id]) }}">
    @csrf
    <input type="hidden" name="version" value="{{ $version }}">
    @if ($type === 'question')
        <label for="edit-title">{{ __('site.post_edits.title_field') }}</label>
        <input type="text" id="edit-title" name="title" maxlength="180" value="{{ old('title', $post->title) }}" required>
    @endif
    <label for="edit-body">{{ __('site.post_edits.body_field') }}</label>
    <textarea id="edit-body" name="body" dir="auto" rows="8" maxlength="20000" required>{{ old('body', $post->body) }}</textarea>
    <label for="edit-summary">{{ __('site.post_edits.summary') }}</label>
    <input type="text" id="edit-summary" name="summary" maxlength="160" value="{{ old('summary') }}" required>
    <div class="row"><button class="btn btn-gold" type="submit">{{ __('site.post_edits.send') }}</button><a class="btn btn-plain" href="{{ $post->url() }}">{{ __('site.post_edits.back') }}</a></div>
</form>
@endsection
