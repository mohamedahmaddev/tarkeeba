@extends('layouts.app')

@section('title', __('site.auth.reset_title'))

@section('content')
<div class="container-narrow">
    <div class="card">
        <h1>{{ __('site.auth.reset_title') }}</h1>
        <p class="small muted" style="margin-block:.4rem 0">{{ __('site.auth.reset_lead') }}</p>
        @if (! $valid)
            <p class="small" style="margin-block:.6rem 0;color:#b3261e">{{ __('site.auth.reset_failed') }}</p>
            <p class="small muted mt-2" style="margin:0"><a href="{{ route('password.request') }}">{{ __('site.auth.forgot_link') }}</a></p>
        @else
        <form method="post" action="{{ route('password.store') }}" class="stack mt-2">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <div class="field">
                <label for="email">{{ __('site.auth.email') }}</label>
                <input id="email" type="email" name="email" value="{{ old('email', $email) }}" required dir="ltr">
                @error('email')
                    <span class="small" style="color:#b3261e">{{ $message }}</span>
                @enderror
            </div>
            <div class="field">
                <label for="password">{{ __('site.auth.new_password') }}</label>
                <input id="password" type="password" name="password" required autocomplete="new-password">
                @error('password')
                    <span class="small" style="color:#b3261e">{{ $message }}</span>
                @enderror
            </div>
            <div class="field">
                <label for="password_confirmation">{{ __('site.auth.password_confirm') }}</label>
                <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password">
            </div>
            <button class="btn btn-gold" type="submit">{{ __('site.auth.reset_button') }}</button>
        </form>
        @endif
    </div>
</div>
@endsection
