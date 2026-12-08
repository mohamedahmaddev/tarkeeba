@extends('layouts.app')

@section('title', __('site.experiment.plural'))

@section('content')
<div class="card">
    <h1>{{ __('site.experiment.plural') }}</h1>
    <p class="small muted">{{ __('site.experiment.hint') }}</p>
</div>

<x-banner key="experiments" />

<div class="grid grid-2 mt-4">
    @forelse ($experiments as $experiment)
        <a class="card card-hover" href="{{ $experiment->url() }}">
            <h3>{{ $experiment->title }}</h3>
            <p class="small muted">{{ $experiment->batches->count() }} {{ __('site.batch.plural') }} · {{ $experiment->user?->name }}</p>
        </a>
    @empty
        <p class="card card-empty">{{ __('site.experiment.no_members') }}</p>
    @endforelse
</div>

<div class="mt-4">{{ $experiments->links('pagination.simple') }}</div>
@endsection
