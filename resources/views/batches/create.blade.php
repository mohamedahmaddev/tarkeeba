@extends('layouts.app')

@section('title', __('site.batch.add'))

@section('content')
<div class="card">
    <h1>{{ __('site.batch.add') }} · {{ $formula->title }}</h1>
</div>

<form method="post" action="{{ route('batches.store', $formula) }}" class="card mt-4">
    @csrf
    @include('batches._form', ['batch' => null])
</form>
@endsection
