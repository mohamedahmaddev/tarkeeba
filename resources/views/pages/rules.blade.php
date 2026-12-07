@extends('layouts.app')

@section('title', __('site.footer.rules'))

@section('content')
<div class="container-narrow">
    <h1>{{ __('site.footer.rules') }}</h1>
    <div class="card mt-2">
        <p class="muted">{{ __('site.auth.register_hint') }}</p>
        <ol class="prose" style="padding-inline-start:1.2rem">
            <li>{{ __('site.home.how_1_body') }}</li>
            <li>{{ __('site.home.how_2_body') }}</li>
            <li>{{ __('site.home.how_3_body') }}</li>
        </ol>
        <p class="small muted">{{ __('site.footer.rights') }}</p>
    </div>
</div>
@endsection
