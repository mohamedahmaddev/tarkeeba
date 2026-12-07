@extends('layouts.app')

@section('title', __('site.credits.page_title'))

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
<section class="card mt-4">
    <h2 style="margin-block-end:.3rem">{{ __('site.credits.data_title') }}</h2>
    <p class="small muted" style="margin:0">{{ __('site.credits.data_intro') }}</p>
    <ul class="small muted mt-2" style="margin:0;padding-inline-start:1.2rem">
        <li>
            <span dir="ltr">pyrfume / Leffingwell</span> —
            <a href="https://github.com/pyrfume/pyrfume-data" rel="noopener" target="_blank" dir="ltr">github.com/pyrfume/pyrfume-data</a>
            — {{ __('site.credits.data_license') }}
        </li>
    </ul>
    <p class="small muted mt-2" style="margin:0">{{ __('site.credits.data_scope') }}</p>
</section>
@endsection
