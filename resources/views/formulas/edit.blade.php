@extends('layouts.app')

@section('title', __('site.actions.edit'))

@section('content')
<div class="card">
    <h1>{{ __('site.actions.edit') }}: {{ $formula->title }}</h1>
    <p class="small muted">{{ __('site.batch.updated') }}</p>
</div>

<form method="post" action="{{ route('formulas.update', $formula) }}" class="card mt-4">
    @method('PUT')
    @include('formulas._form', ['current' => $formula, 'batch' => $batch])
</form>
@endsection
