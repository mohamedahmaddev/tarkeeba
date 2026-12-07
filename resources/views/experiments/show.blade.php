@extends('layouts.app')

@section('title', $experiment->title)
@section('description', \Illuminate\Support\Str::limit((string) $experiment->hypothesis, 150))

@section('content')
<nav class="small muted"><a href="{{ route('experiments.index') }}">{{ __('site.experiment.plural') }}</a></nav>

<div class="card mt-2">
    <h1>{{ $experiment->title }}</h1>
    <p class="small muted">
        <a href="{{ $experiment->user->url() }}">{{ $experiment->user->name }}</a>
        @if ($experiment->variable) · {{ __('site.experiment.variable') }}: {{ $experiment->variable }} @endif
        @if ($experiment->is_seeded) · <span class="chip chip-rose tiny">{{ __('site.common.seeded') }}</span>@endif
    </p>
    @if ($experiment->hypothesis)<p class="prose mt-2" dir="auto">{{ $experiment->hypothesis }}</p>@endif
</div>

<section class="mt-4">
    <div class="section-head"><h2>{{ __('site.experiment.members') }}</h2></div>
    @if ($experiment->batches->isEmpty())
        <p class="small muted">{{ __('site.experiment.no_members') }}</p>
    @else
        @include('experiments._table', ['batches' => $experiment->batches])
    @endif
</section>
@endsection
