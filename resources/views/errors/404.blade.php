@extends('layouts.app')

@section('title', __('site.errors.not_found'))

@section('content')
<div class="container-narrow center" style="padding-block:4rem">
    <h1>{{ __('site.errors.not_found') }}</h1>
    <a class="btn btn-gold mt-2" href="{{ route('home') }}">{{ __('site.nav.home') }}</a>
</div>
@endsection
