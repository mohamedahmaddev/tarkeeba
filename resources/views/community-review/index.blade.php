@extends('layouts.app')
@section('title', __('site.community_review.title'))
@section('content')
<h1>{{ __('site.community_review.title') }}</h1>
<p class="muted">{{ __('site.community_review.intro') }}</p>
<div class="stack mt-3">
    @forelse ($flags as $flag)
        @if ($flag->reportable)
            @php($post = $flag->reportable)
            @php($isAnswer = $post instanceof \App\Models\Answer)
            <article class="card">
                <h2><a href="{{ $post->url() }}">{{ $isAnswer ? __('site.report.answer_on').': '.($post->question?->title ?? '') : $post->title }}</a></h2>
                <p>{{ __('site.report.reason') }}: {{ __('site.report.reasons.'.$flag->reason) }}</p>
                <form class="row" method="post" action="{{ route('community-review.store', $flag) }}" style="gap:.5rem;flex-wrap:wrap">
                    @csrf
                    <button class="btn btn-gold btn-sm" name="recommendation" value="escalate">{{ __('site.community_review.escalate') }}</button>
                    <button class="btn btn-plain btn-sm" name="recommendation" value="keep">{{ __('site.community_review.keep') }}</button>
                </form>
            </article>
        @endif
    @empty
        <p class="muted">{{ __('site.community_review.empty') }}</p>
    @endforelse
</div>
<x-pagination :paginator="$flags" />
@endsection
