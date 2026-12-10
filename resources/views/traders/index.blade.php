@extends('layouts.app')

@section('title', __('site.traders.title'))

@inject('settings', \App\Services\Settings::class)

@section('content')
<div class="row-between">
    <h1>{{ __('site.traders.title') }}</h1>
</div>

<p class="muted">{{ __('site.traders.intro') }}</p>
@if ($settings->on('traders_note'))
    <p class="small muted">{{ __('site.traders.directory_note') }}</p>
@endif

@foreach ([[__('site.traders.suppliers'), $suppliers], [__('site.traders.shops'), $shops]] as [$heading, $rows])
    <h2 class="mt-4">{{ $heading }}</h2>

    <div class="grid grid-3">
        @forelse ($rows as $trader)
            <div class="card">
                <div class="row-between">
                    <strong style="font-family: var(--font-display); font-size: 1.15rem">{{ $trader->displayName() }}</strong>
                    @if ($settings->on('traders_verified_badge') && $trader->is_verified)<span class="chip chip-ok tiny">{{ __('site.traders.verified') }}</span>@endif
                </div>

                <div class="row mt-2">
                    @if ($settings->on('house_kind_labels') && $trader->kindLabel())<span class="chip chip-soft">{{ $trader->kindLabel() }}</span>@endif
                    @if ($settings->on('traders_area') && $trader->area)<span class="chip">{{ $trader->area }}</span>@endif
                </div>

                @if ($settings->on('traders_stocks') && $trader->stocks)
                    <p class="small mt-2"><span class="muted">{{ __('site.traders.stocks') }}:</span> {{ $trader->stocks }}</p>
                @endif

                @if ($settings->on('traders_description') && $trader->description)
                    <p class="small muted">{{ \Illuminate\Support\Str::limit($trader->description, 160) }}</p>
                @endif

                <div class="row mt-2">
                    @if ($settings->on('traders_source_chip') && $trader->source_url)
                        <span class="chip chip-soft">{{ $trader->source_kind === \App\Models\House::SOURCE_GROUP ? __('site.traders.source') : __('site.traders.source_web') }}</span>
                        <a class="small" href="{{ $trader->source_url }}" target="_blank" rel="nofollow noopener">{{ __('site.traders.source_link') }}</a>
                    @endif
                    <a class="small" href="{{ $trader->url() }}">{{ __('site.traders.open_page', ['name' => $trader->displayName()]) }}</a>
                </div>
            </div>
        @empty
            <p class="muted">{{ __('site.traders.empty') }}</p>
        @endforelse
    </div>
@endforeach
@endsection
