@extends('layouts.app')

@section('title', __('site.nav.new_formula'))

@section('content')
<div class="container-narrow">
    <h1>{{ __('site.nav.new_formula') }}</h1>
    <p class="muted">{{ __('site.formula.notes') }} — {{ __('site.home.how_2_body') }}</p>

    <form method="post" action="{{ route('formulas.store') }}" class="card mt-2">
        @csrf
        @include('formulas._form')
    </form>
</div>
@endsection
