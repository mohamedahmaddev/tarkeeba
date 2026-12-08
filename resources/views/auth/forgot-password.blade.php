@extends('layouts.app')

@section('title', __('site.auth.forgot_title'))

@section('content')
<div class="container-narrow">
    <div class="card">
        <h1>{{ __('site.auth.forgot_title') }}</h1>
        <p class="small muted" style="margin-block:.4rem 0">{{ __('site.auth.forgot_lead') }}</p>
        @if (session('status'))
            <p class="small" style="margin-block:.6rem 0">{{ session('status') }}</p>
        @endif
        <form method="post" action="{{ route('password.email') }}" class="stack mt-2">
            @csrf
            <div class="field">
                <label for="email">{{ __('site.auth.email') }}</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus dir="ltr">
                @error('email')
                    <span class="small" style="color:#b3261e">{{ $message }}</span>
                @enderror
            </div>
            <button class="btn btn-gold" type="submit">{{ __('site.auth.send_link') }}</button>
        </form>
        <p class="small muted mt-2">
            <a href="{{ route('login') }}">{{ __('site.auth.back_to_login') }}</a>
        </p>
    </div>
</div>
@endsection
