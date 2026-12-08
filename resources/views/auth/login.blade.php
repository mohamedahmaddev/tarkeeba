@extends('layouts.app')

@section('title', __('site.auth.login_title'))

@section('content')
<div class="container-narrow">
    <div class="card">
        <h1>{{ __('site.auth.login_title') }}</h1>
        <form method="post" action="{{ route('login') }}" class="stack mt-2">
            @csrf
            <div class="field">
                <label for="login">{{ __('site.auth.username') }} / {{ __('site.auth.email') }}</label>
                <input id="login" type="text" name="login" value="{{ old('login') }}" required autofocus>
            </div>
            <div class="field">
                <label for="password">{{ __('site.auth.password') }}</label>
                <input id="password" type="password" name="password" required>
            </div>
            <label class="row small">
                <input type="checkbox" name="remember" value="1" style="width:auto">
                {{ __('site.auth.remember') }}
            </label>
            <button class="btn btn-gold" type="submit">{{ __('site.nav.login') }}</button>
        </form>
        <p class="small muted mt-2">
            <a href="{{ route('password.request') }}">{{ __('site.auth.forgot_link') }}</a>
        </p>
        <p class="small muted mt-2">
            {{ __('site.auth.no_account') }} <a href="{{ route('register') }}">{{ __('site.nav.register') }}</a>
        </p>
    </div>
</div>
@endsection
