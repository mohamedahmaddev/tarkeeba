@extends('layouts.app')

@section('title', $house->displayName())

@inject('settings', \App\Services\Settings::class)

@section('content')
<nav class="small muted"><a href="{{ route('houses.index') }}">{{ __('site.house.plural') }}</a></nav>

<div class="card mt-2">
    <div class="row-between">
        <div>
            <h1 style="margin-block-end:.3rem">{{ $house->displayName() }}</h1>
            @if (\App\Models\Setting::flag('views_houses') && $house->views_count > 0)
                <p class="small muted" style="margin:.35rem 0 0">{{ number_format($house->views_count) }} مشاهدة</p>
            @endif
            <div class="row">
                @if ($house->is_verified)<span class="chip chip-ok">{{ __('site.house.verified') }}</span>@endif
                @if ($house->country)<span class="chip">{{ $house->country }}</span>@endif
                @if ($settings->on('house_kind_labels') && $house->kindLabel())<span class="chip chip-soft">{{ $house->kindLabel() }}</span>@endif
                @if ($house->website)
                    <a class="chip" href="{{ $house->website }}" target="_blank" rel="nofollow noopener">{{ __('site.house.website') }} ↗</a>
                @endif
            </div>
        </div>
    </div>
    @if ($house->description)
        <p class="prose mt-2" dir="auto">{{ $house->description }}</p>
    @endif
    @if ($house->source_note)
        <p class="tiny muted mt-3" dir="auto">{{ $house->source_note }}</p>
    @endif
</div>

@php($houseCodes = \App\Models\CodeHouseMatch::query()->where('house_id', $house->id)->with('code')->orderBy('position')->get())
@if ($houseCodes->isNotEmpty())
    <section class="mt-4">
        <div class="section-head"><h2>{{ __('codes.title') }}</h2></div>
        <div class="row" style="gap:.4rem;flex-wrap:wrap">
            @foreach ($houseCodes as $match)
                @if ($match->code)
                    <a class="chip chip-gold" href="{{ $match->code->url() }}">{{ $match->code->name() }}</a>
                @endif
            @endforeach
        </div>
        <p class="small mt-2"><a href="{{ route('codes.index', ['house' => $house->slug]) }}">{{ __('codes.labels.all') }}</a></p>
    </section>
@endif

<section class="mt-4">
    <div class="section-head"><h2>{{ __('site.house.offers') }}</h2></div>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>{{ __('site.oil.one') }}</th>
                    <th>{{ __('site.oil.label') }}</th>
                    <th>{{ __('site.oil.price') }}</th>
                    <th>{{ __('site.review.rating') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($offers as $offer)
                    <tr>
                        <td><a href="{{ $offer->oil->url() }}">{{ $offer->oil->displayName() }}</a></td>
                        <td>{{ $offer->label ?: __('site.misc.not_set') }}</td>
                        <td>{{ $offer->price !== null ? number_format($offer->price, 2).' '.$offer->currency : '' }}</td>
                        <td><x-stars :value="$offer->rating_avg" :count="$offer->rating_count" /></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="small muted">{{ __('site.oil.no_offers') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <x-pagination :paginator="$offers" />
</section>
@endsection
