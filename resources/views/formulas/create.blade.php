@extends('layouts.app')

@section('title', __('site.formula.new'))

@section('content')
<div class="card">
    <h1>{{ __('site.formula.new') }}</h1>
    <p class="small muted">{{ __('site.experiment.hint') }}</p>
</div>

<form method="post" action="{{ route('formulas.store') }}" class="card mt-4">
    @include('formulas._form')
</form>
@endsection
