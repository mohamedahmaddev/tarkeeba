@extends('layouts.app')

@section('title', __('site.person.plural'))

@section('content')
<h1>{{ __('site.person.plural') }}</h1>
<p class="muted">{{ __('site.home.how_3_body') }}</p>

<div class="grid grid-3 mt-3">
    @forelse ($contributors as $person)
        <x-person-card :person="$person" />
    @empty
        <p class="muted">{{ __('site.person.empty') }}</p>
    @endforelse
</div>
@endsection
