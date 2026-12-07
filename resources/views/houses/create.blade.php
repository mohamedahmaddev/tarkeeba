@extends('layouts.app')

@section('title', __('site.house.one'))

@section('content')
<div class="container-narrow">
    <h1>{{ __('site.house.one') }}</h1>
    <form method="post" action="{{ route('houses.store') }}" class="card mt-2">
        @csrf
        <div class="form-grid">
            <div class="field">
                <label for="name">{{ __('site.house.name') }}</label>
                <input id="name" type="text" name="name" value="{{ old('name') }}" required maxlength="90" dir="auto">
            </div>
            <div class="field">
                <label for="country">{{ __('site.house.country') }}</label>
                <input id="country" type="text" name="country" value="{{ old('country') }}" maxlength="64" dir="auto">
            </div>
            <div class="field field-full">
                <label for="website">{{ __('site.house.website') }}</label>
                <input id="website" type="url" name="website" value="{{ old('website') }}" maxlength="255">
            </div>
            <div class="field field-full">
                <label for="description">{{ __('site.house.description') }}</label>
                <textarea id="description" name="description" maxlength="1000" dir="auto">{{ old('description') }}</textarea>
            </div>
            <input type="text" name="nickname" class="hp-field" tabindex="-1" autocomplete="off" aria-hidden="true">
        </div>
        <button class="btn btn-gold mt-2" type="submit">{{ __('site.actions.save') }}</button>
    </form>
</div>
@endsection
