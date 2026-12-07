@extends('layouts.app')

@section('title', __('site.credits.title'))

@section('content')
<div class="row-between">
    <div>
        <h1 style="margin-block-end:.2rem">{{ __('site.credits.title') }}</h1>
        <p class="muted" style="margin:0;max-width:70ch">{{ __('site.credits.intro') }}</p>
    </div>
    <a class="btn btn-ghost" href="{{ url('/') }}">{{ __('site.credits.back') }}</a>
</div>

<div class="table-wrap mt-3">
    <table class="table credits-table">
        <thead>
            <tr>
                <th>{{ __('site.credits.photo') }}</th>
                <th>{{ __('site.credits.author') }}</th>
                <th>{{ __('site.credits.license') }}</th>
                <th>{{ __('site.credits.source') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach (config('images.photos') as $photo)
                <tr>
                    <td>{{ $photo['title'] }}</td>
                    <td>{{ $photo['author'] }}</td>
                    <td><a href="{{ $photo['license_url'] }}" rel="license noopener" target="_blank">{{ $photo['license'] }}</a></td>
                    <td><a href="{{ $photo['source_url'] }}" rel="noopener" target="_blank">Wikimedia Commons</a></td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection
