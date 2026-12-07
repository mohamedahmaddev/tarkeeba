@extends('layouts.app')

@section('title', __('site.actions.add_oil'))

@section('content')
<div class="container-narrow">
    <h1>{{ __('site.actions.add_oil') }}</h1>
    <p class="muted">{{ __('site.home.how_1_body') }}</p>

    <form method="post" action="{{ route('oils.store') }}" class="card mt-2">
        @csrf
        <div class="form-grid">
            <div class="field">
                <label for="name">{{ __('site.oil.name') }}</label>
                <input id="name" type="text" name="name" value="{{ old('name') }}" required maxlength="90" dir="auto">
            </div>
            <div class="field">
                <label for="name_en">{{ __('site.oil.name_en') }}</label>
                <input id="name_en" type="text" name="name_en" value="{{ old('name_en') }}" maxlength="90">
            </div>
            <div class="field">
                <label for="section_id">{{ __('site.filters.section') }}</label>
                <select id="section_id" name="section_id">
                    <option value="">{{ __('site.filters.all') }}</option>
                    @foreach ($sections as $item)
                        <option value="{{ $item->id }}" @selected((int) old('section_id') === $item->id)>
                            {{ $item->parent ? $item->parent->name().' — ' : '' }}{{ $item->name() }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="family">{{ __('site.oil.family') }}</label>
                <input id="family" type="text" name="family" value="{{ old('family') }}" maxlength="64" dir="auto">
            </div>
            <div class="field">
                <label for="origin">{{ __('site.oil.origin') }}</label>
                <input id="origin" type="text" name="origin" value="{{ old('origin') }}" maxlength="120" dir="auto">
            </div>
            <div class="field field-full">
                <label for="description">{{ __('site.oil.description') }}</label>
                <textarea id="description" name="description" maxlength="2000" dir="auto">{{ old('description') }}</textarea>
            </div>
            <input type="text" name="nickname" class="hp-field" tabindex="-1" autocomplete="off" aria-hidden="true">
            <input type="hidden" name="form_time" value="{{ time() }}">
        </div>
        <button class="btn btn-gold mt-2" type="submit">{{ __('site.actions.save') }}</button>
    </form>
</div>
@endsection
