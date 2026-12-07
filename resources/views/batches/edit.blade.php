@extends('layouts.app')

@section('title', __('site.batch.edit'))

@section('content')
<div class="card">
    <h1>{{ __('site.batch.edit') }} · {{ $batch->labelText() }}</h1>
    <p class="small muted">{{ __('site.batch.updated') }}</p>
</div>

<form method="post" action="{{ route('batches.update', [$formula, $batch]) }}" class="card mt-4">
    @csrf @method('PUT')
    @include('batches._form', ['batch' => $batch])
    <div class="field mt-2">
        <label for="reason">{{ __('site.batch.notes') }}</label>
        <input id="reason" type="text" name="reason" maxlength="200" dir="auto">
    </div>
</form>
@endsection
