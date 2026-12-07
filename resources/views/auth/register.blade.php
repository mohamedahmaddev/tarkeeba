@extends('layouts.app')

@section('title', __('site.auth.register_title'))

@section('content')
<div class="container-narrow">
    <div class="card">
        <h1>{{ __('site.auth.register_title') }}</h1>
        <p class="muted">{{ __('site.auth.register_hint') }}</p>
        <form method="post" action="{{ route('register') }}" class="form-grid mt-2">
            @csrf
            <div class="field">
                <label for="name">{{ __('site.auth.name') }}</label>
                <input id="name" type="text" name="name" value="{{ old('name') }}" required maxlength="60" dir="auto">
            </div>
            <div class="field">
                <label for="username">{{ __('site.auth.username') }}</label>
                <input id="username" type="text" name="username" value="{{ old('username') }}" required maxlength="24">
            </div>
            <div class="field field-full">
                <label for="email">{{ __('site.auth.email') }}</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required maxlength="120">
            </div>
            <div class="field">
                <label for="password">{{ __('site.auth.password') }}</label>
                <input id="password" type="password" name="password" required>
            </div>
            <div class="field">
                <label for="password_confirmation">{{ __('site.auth.password_confirm') }}</label>
                <input id="password_confirmation" type="password" name="password_confirmation" required>
            </div>
            <input type="text" name="nickname" class="hp-field" tabindex="-1" autocomplete="off" aria-hidden="true">
            <input type="hidden" name="form_time" value="{{ time() }}">
            <div class="field-full">
                <button class="btn btn-gold" type="submit">{{ __('site.nav.register') }}</button>
            </div>
        </form>
        <p class="small muted mt-2">
            {{ __('site.auth.have_account') }} <a href="{{ route('login') }}">{{ __('site.nav.login') }}</a>
        </p>
    </div>
</div>
@endsection
