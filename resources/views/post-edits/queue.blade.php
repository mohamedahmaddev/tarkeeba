@extends('layouts.admin')
@section('title', __('site.post_edits.queue'))
@section('admin')
<h2>{{ __('site.post_edits.queue') }}</h2>
<div class="stack">
    @forelse ($pending as $edit)
        @php($post = $edit->post())
        @if ($post)
            <article class="card">
                <h3><a href="{{ $post->url() }}">{{ $post->title ?? $post->question?->title }}</a></h3>
                <p dir="auto">{{ $edit->summary }}</p>
                <details>
                    <summary>{{ __('site.post_edits.compare') }}</summary>
                    <div class="grid grid-2 mt-2">
                        @foreach (['before', 'after'] as $side)
                            <section><h4>{{ __('site.post_edits.'.$side) }}</h4>
                                @if (isset($edit->{$side}['title']))<strong dir="auto">{{ $edit->{$side}['title'] }}</strong>@endif
                                <p class="prose" dir="auto" style="white-space:pre-wrap;overflow-wrap:anywhere">{{ $edit->{$side}['body'] }}</p>
                            </section>
                        @endforeach
                    </div>
                </details>
                <form method="post" action="{{ route('admin.post-edits.review', $edit) }}" class="row mt-2">
                    @csrf @method('PATCH')
                    <button class="btn btn-gold btn-sm" name="decision" value="applied">{{ __('site.post_edits.apply') }}</button>
                    <button class="btn btn-plain btn-sm" name="decision" value="rejected">{{ __('site.post_edits.reject') }}</button>
                </form>
            </article>
        @endif
    @empty
        <p>{{ __('site.post_edits.empty_queue') }}</p>
    @endforelse
</div>
<x-pagination :paginator="$pending" />
@endsection
