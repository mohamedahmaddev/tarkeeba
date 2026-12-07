@extends('layouts.app')

@section('title', __('qa.form.edit_title'))

@section('content')
<div class="container-narrow">
    <h1>{{ __('qa.form.edit_title') }}</h1>
    <x-questions.form :question="$question" />
</div>
@endsection
