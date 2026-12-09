@extends('layouts.app')

@section('title', __('site.tips.title'))

@section('content')
<div class="row-between">
    <div>
        <h1 style="margin-block-end:.2rem">{{ __('site.tips.title') }}</h1>
        <p class="muted" style="margin:0;max-width:70ch">{{ __('site.tips.intro') }}</p>
    </div>
</div>

@forelse ($groups as $topic => $tips)
    <section class="mt-4">
        <div class="section-head">
            <h2>{{ __('site.tips.topics.'.$topic) }}</h2>
        </div>
        <div class="grid grid-2">
            @foreach ($tips as $tip)
                <article class="card {{ $topic === 'safety' ? 'safety-answer' : '' }}">
                    <p class="prose" dir="auto" style="margin:0">{!! nl2br(e($tip->body)) !!}</p>
                    <p class="tiny muted" style="margin-block-end:0">
                        @if ($tip->source_url)
                            {{ __('site.tips.source') }}:
                            <a href="{{ $tip->source_url }}" target="_blank" rel="nofollow noopener">{{ $tip->sourceText() }}</a>
                            @if ($tip->question)
                                · <a href="{{ $tip->question->url() }}">{{ __('site.tips.thread') }}</a>
                            @endif
                        @else
                            {{ __('site.tips.site_knowledge') }}
                        @endif
                    </p>
                </article>
            @endforeach
        </div>
    </section>
@empty
    <p class="muted mt-3">{{ __('site.tips.empty') }}</p>
@endforelse
@endsection
