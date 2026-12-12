@extends('layouts.app')
@section('title', __('site.post_edits.history'))
@section('content')
<h1>{{ __('site.post_edits.history') }}</h1>
<p><a href="{{ $post->url() }}">{{ __('site.post_edits.back') }}</a></p>
<p class="muted">{{ __('site.post_edits.history_note') }}</p>
<div class="stack">
    @forelse ($history as $revision)
        <article class="card">
            <p>{{ $revision->applied_at?->translatedFormat('j F Y H:i') }} · {{ $revision->editor?->name ?? __('site.post_edits.member_unavailable') }}</p>
            @if (($revision->before['title'] ?? null) !== ($revision->after['title'] ?? null))<span class="chip">{{ __('site.post_edits.title_field') }}</span>@endif
            @if (($revision->before['tags'] ?? null) !== ($revision->after['tags'] ?? null))<span class="chip">{{ __('site.retag.tags') }}</span>@endif
            @if (($revision->before['body'] ?? null) !== ($revision->after['body'] ?? null))<span class="chip">{{ __('site.post_edits.body_field') }}</span>@endif
        </article>
    @empty
        <p>{{ __('site.post_edits.empty_history') }}</p>
    @endforelse
</div>
<x-pagination :paginator="$history" />
@endsection
