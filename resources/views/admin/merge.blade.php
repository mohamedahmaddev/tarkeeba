@extends('layouts.admin')

@section('title', __('site.admin.merge'))

@section('content')
<div class="card">
    <h1>{{ __('site.admin.merge') }}</h1>
    <p class="small muted">{{ __('site.admin.merge_hint') }}</p>
    <div class="row mt-2">
        <a class="btn {{ $type === 'oils' ? 'btn-gold' : 'btn-ghost' }} btn-sm" href="{{ route('admin.merge.index', ['type' => 'oils']) }}">{{ __('site.admin.merge_oils') }}</a>
        <a class="btn {{ $type === 'offers' ? 'btn-gold' : 'btn-ghost' }} btn-sm" href="{{ route('admin.merge.index', ['type' => 'offers']) }}">{{ __('site.admin.merge_offers') }}</a>
    </div>
    <form method="get" action="{{ route('admin.merge.index') }}" class="row mt-2">
        <input type="hidden" name="type" value="{{ $type }}">
        <input type="search" name="q" value="{{ $query }}" placeholder="{{ __('site.common.search') }}">
        <button class="btn btn-ghost btn-sm" type="submit">{{ __('site.common.search') }}</button>
    </form>
</div>

@if ($type === 'oils')
    <form method="post" action="{{ route('admin.merge.oils') }}" class="card mt-4">
        @csrf
        <div class="form-grid">
            <div class="field">
                <label for="from_id">{{ __('site.admin.merge_from') }}</label>
                <select id="from_id" name="from_id" required>
                    @foreach ($oils as $oil)
                        <option value="{{ $oil->id }}">{{ $oil->displayName() }} ({{ $oil->offers_count }} / {{ $oil->formulas_count }})</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="to_id">{{ __('site.admin.merge_to') }}</label>
                <select id="to_id" name="to_id" required>
                    @foreach ($oils as $oil)
                        <option value="{{ $oil->id }}">{{ $oil->displayName() }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <button class="btn btn-danger mt-2" type="submit">{{ __('site.admin.merge') }}</button>
    </form>
@else
    <form method="post" action="{{ route('admin.merge.offers') }}" class="card mt-4">
        @csrf
        <div class="form-grid">
            <div class="field">
                <label for="from_id">{{ __('site.admin.merge_from') }}</label>
                <select id="from_id" name="from_id" required>
                    @foreach ($offers as $offer)
                        <option value="{{ $offer->id }}">{{ $offer->oil?->displayName() }} · {{ $offer->house?->displayName() }} · {{ $offer->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="to_id">{{ __('site.admin.merge_to') }}</label>
                <select id="to_id" name="to_id" required>
                    @foreach ($offers as $offer)
                        <option value="{{ $offer->id }}">{{ $offer->oil?->displayName() }} · {{ $offer->house?->displayName() }} · {{ $offer->label() }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <button class="btn btn-danger mt-2" type="submit">{{ __('site.admin.merge') }}</button>
    </form>
@endif
@endsection
