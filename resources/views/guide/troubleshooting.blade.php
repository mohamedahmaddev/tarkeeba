@extends('layouts.app')

@section('title', __('guide.troubleshooting.title'))

@section('content')
<article class="card">
    <h1>{{ __('guide.troubleshooting.title') }}</h1>
    <p class="prose" dir="auto">{{ __('guide.troubleshooting.lead') }}</p>

    <h2 class="mt-3">{{ __('guide.troubleshooting.causes_title') }}</h2>
    <ul class="prose" dir="auto">
        @foreach (__('guide.troubleshooting.causes') as $cause)
            <li>{{ $cause }}</li>
        @endforeach
    </ul>

    <h2 class="mt-3">{{ __('guide.troubleshooting.mechanism_title') }}</h2>
    <p class="prose" dir="auto">{{ __('guide.troubleshooting.mechanism_body') }}</p>

    <h3 class="mt-2">{{ __('guide.troubleshooting.mechanism_test_title') }}</h3>
    <ul class="prose" dir="auto">
        @foreach (__('guide.troubleshooting.mechanism_test') as $step)
            <li>{{ $step }}</li>
        @endforeach
    </ul>

    <h3 class="mt-2">{{ __('guide.troubleshooting.mechanism_alt_title') }}</h3>
    <p class="prose" dir="auto">{{ __('guide.troubleshooting.mechanism_alt') }}</p>

    <h2 class="mt-3">{{ __('guide.troubleshooting.ask_title') }}</h2>
    <p class="small muted" dir="auto">{{ __('guide.troubleshooting.ask_lead') }}</p>
    <ul class="prose" dir="auto">
        @foreach (__('guide.troubleshooting.ask_items') as $item)
            <li>{{ $item }}</li>
        @endforeach
    </ul>

    <h2 class="mt-3">{{ __('guide.troubleshooting.cases_title') }}</h2>
    <ul class="prose" dir="auto">
        @foreach (__('guide.troubleshooting.cases') as $case)
            <li>{{ $case }}</li>
        @endforeach
    </ul>

    <h2 class="mt-3">{{ __('guide.troubleshooting.alcohol_title') }}</h2>
    <p class="prose" dir="auto">{{ __('guide.troubleshooting.alcohol_body') }}</p>
    <p class="small"><a href="{{ route('alcohols.index') }}">{{ __('guide.troubleshooting.alcohol_link') }}</a></p>

    <h2 class="mt-3">{{ __('guide.troubleshooting.bases_title') }}</h2>
    <p class="small muted" dir="auto">{{ __('guide.troubleshooting.bases_lead') }}</p>
    <ul class="prose" dir="auto">
        @foreach (__('guide.troubleshooting.bases') as $base)
            <li>{{ $base }}</li>
        @endforeach
    </ul>

    <div class="row mt-3" style="gap:.5rem;flex-wrap:wrap">
        <a class="btn btn-plain btn-sm" href="{{ route('codes.index') }}">{{ __('guide.troubleshooting.codes_link') }}</a>
        <a class="btn btn-gold btn-sm" href="{{ route('questions.index') }}">{{ __('guide.troubleshooting.ask_link') }}</a>
    </div>

    <p class="tiny muted mt-3" dir="auto">{{ __('guide.troubleshooting.source') }}</p>
</article>
@endsection
