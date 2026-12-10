@extends('layouts.app')

@section('title', __('site.alcohol.title'))

@section('content')
<div class="row-between">
    <div>
        <h1 style="margin-block-end:.2rem">{{ __('site.alcohol.title') }}</h1>
        <p class="muted" style="margin:0;max-width:70ch">{{ __('site.alcohol.intro') }}</p>
    </div>
</div>

@inject('settings', \App\Services\Settings::class)
@if ($settings->on('alcohol_safety_line'))
    <div class="notice notice-danger" role="note">
        <x-icon name="alert" :size="16" />
        <span>{{ __('site.alcohol.safety_line') }}</span>
    </div>
@endif

@include('partials.alcohol-guide')

<div class="grid grid-2 mt-4">
    @foreach ($types as $type)
        <article class="card">
            <div class="row-between">
                <h3 style="margin:0">{{ $type->name() }}</h3>
                <span class="chip {{ ['recommended' => 'chip-ok', 'works' => 'chip-gold', 'avoid' => 'chip-danger', 'forbidden' => 'chip-danger'][$type->status] ?? 'chip' }}">
                    {{ __('site.alcohol.status.'.$type->status) }}
                </span>
            </div>
            <p class="small muted" style="margin-block:.35rem .6rem">
                {{ __('site.alcohol.strength') }}: <bdi>{{ $type->strength }}</bdi>
            </p>
            <p dir="auto" style="margin-block-end:.6rem">{{ $type->summary() }}</p>
            @if ($type->report())
                <p class="small muted" dir="auto" style="margin-block-end:.6rem">{{ $type->report() }}</p>
            @endif
            @if ($type->source_note)
                <p class="tiny muted" style="margin:0">{{ __('site.alcohol.source') }}: {{ $type->source_note }}</p>
            @endif
            <div class="row-between mt-2" style="gap:.5rem;flex-wrap:wrap">
                <x-stars :value="$type->rating_avg" :count="$type->rating_count" />
                <a class="btn btn-plain btn-sm" href="{{ $type->url() }}">{{ __('site.alcohol.social.open') }}</a>
            </div>
        </article>
    @endforeach
</div>

@if ($brands->isNotEmpty())
    <section class="mt-4">
        <div class="section-head">
            <h2>{{ __('site.alcohol.brands.title') }}</h2>
        </div>
        <p class="muted" style="max-width:70ch;margin-block-end:.75rem">{{ __('site.alcohol.brands.intro') }}</p>
        <div class="card">
            <table class="table">
                <thead>
                    <tr>
                        <th>{{ __('site.alcohol.brands.brand') }}</th>
                        <th>{{ __('site.alcohol.brands.strength') }}</th>
                        <th>{{ __('site.review.rating') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($brands as $brand)
                        <tr>
                            <td dir="auto"><a href="{{ $brand->url() }}">{{ $brand->name_ar }}</a></td>
                            <td><bdi>{{ $brand->strength ?: __('site.alcohol.brands.unknown') }}</bdi></td>
                            <td><x-stars :value="$brand->rating_avg" :count="$brand->rating_count" /></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endif
@endsection
