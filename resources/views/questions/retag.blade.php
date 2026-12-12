@extends('layouts.app')
@section('title', __('site.retag.title'))
@section('content')
<h1>{{ __('site.retag.title') }}</h1>
<p><a href="{{ $question->url() }}">{{ $question->title }}</a></p>
<p class="muted">{{ __('site.retag.instructions') }}</p>
<form class="card stack" method="post" action="{{ route('questions.retag.update', $question) }}">
    @csrf @method('PATCH')
    <input type="hidden" name="version" value="{{ $version }}">
    <fieldset>
        <legend>{{ __('site.retag.tags') }}</legend>
        <div class="grid mt-2" style="grid-template-columns:repeat(auto-fit,minmax(110px,1fr));gap:.65rem">
            @foreach ($available as $tag)
                <label><input type="checkbox" name="tags[]" value="{{ $tag->id }}" @checked(in_array($tag->id, old('tags', $current)))> {{ $tag->name() }}</label>
            @endforeach
        </div>
    </fieldset>
    <div><button class="btn btn-gold" type="submit">{{ __('site.common.save') }}</button></div>
</form>
@endsection
