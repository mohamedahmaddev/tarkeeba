@extends('layouts.app')

@section('title', __('site.actions.edit').' — '.$formula->title)

@section('content')
<div class="container-narrow">
    <h1>{{ __('site.actions.edit') }}</h1>

    <form method="post" action="{{ route('formulas.update', $formula) }}" class="card mt-2">
        @csrf
        @method('PUT')
        @include('formulas._form', ['formula' => $formula])
    </form>
</div>
@endsection
