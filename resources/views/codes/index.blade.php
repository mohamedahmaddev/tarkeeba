@extends('layouts.app')

@section('title', __('codes.title'))

@section('content')
<div class="section-head">
    <h1>{{ __('codes.title') }}</h1>
</div>

<p class="prose" dir="auto">{{ __('codes.lead') }}</p>

@inject('settings', \App\Services\Settings::class)
@if ($settings->on('codes_numbers_note'))
    <div class="notice notice-soft" dir="auto">
        <x-icon name="alert" :size="16" />
        <span>{{ __('codes.numbers.lead') }}</span>
    </div>
@endif

@if ($settings->on('codes_source_note'))
    <p class="small muted" dir="auto">{{ __('codes.source') }}</p>
    <p class="small muted" dir="auto">{{ __('codes.caveat') }}</p>
@endif

<div class="row mt-2" style="gap:.4rem;flex-wrap:wrap">
    <span class="small muted">{{ __('codes.labels.filter_house') }}:</span>
    @foreach ($houses as $house)
        <a class="chip {{ $activeHouse && $activeHouse->id === $house->id ? 'chip-gold' : 'chip-soft' }}"
           href="{{ route('codes.index', ['house' => $house->slug]) }}">{{ $house->name }}</a>
    @endforeach
</div>

@if ($activeHouse)
    <p class="small mt-2">{{ __('codes.labels.filter_active') }} <strong>{{ $activeHouse->name }}</strong>
        · <a href="{{ route('codes.index') }}">{{ __('codes.labels.clear_filter') }}</a></p>
@endif

<p class="small mt-2"><a href="{{ route('guide.troubleshooting') }}">{{ __('codes.labels.guide') }}</a></p>

<h2 class="mt-4">{{ __('codes.labels.answered') }} <span class="muted">({{ $answered->count() }})</span></h2>

<div class="codes-list">
    @foreach ($answered as $code)
        <article class="card code-card">
            <div class="row-between">
                <div>
                    <h3 style="margin:0"><a href="{{ $code->url() }}">{{ $code->name() }}</a></h3>
                    <span class="chip chip-soft" title="{{ $code->evidenceHint() }}">{{ $code->evidenceLabel() }}</span>
                    @if ($code->hasPoll())
                        <span class="chip chip-soft">{{ __('codes.labels.poll_chip') }}</span>
                    @endif
                    @if ($code->hasOriginal())
                        <p class="tiny muted" style="margin:.35rem 0 0" dir="auto">{{ __('codes.labels.original') }}: {{ $code->original_name }}@if ($code->original_house) · {{ $code->original_house }}@endif</p>
                    @endif
                </div>
            </div>

            @if ($code->hasPoll())
                <h4 class="code-sub">{{ __('codes.labels.poll') }}@if ($code->poll_options) <span class="muted">· {{ __('codes.labels.poll_options', ['count' => $code->poll_options]) }}</span>@endif @if ($code->poll_sample) <span class="muted">· {{ $code->poll_sample }}</span>@endif</h4>
                <p class="tiny muted" dir="auto">{{ __('codes.numbers.poll_note') }}</p>
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>{{ __('codes.labels.house') }}</th>
                                <th>{{ __('codes.labels.poll_share') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($code->pollMatches() as $match)
                                <tr>
                                    <td>
                                        @if ($match->house)
                                            <a href="{{ $match->house->url() }}">{{ $match->house_name }}</a>
                                        @else
                                            {{ $match->house_name }}
                                        @endif
                                    </td>
                                    <td>{{ __('codes.labels.share_value', ['value' => $match->ratio]) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            @if ($code->mixingMatches()->isNotEmpty())
                <h4 class="code-sub">{{ __('codes.labels.mixing') }}</h4>
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>{{ __('codes.labels.house') }}</th>
                                <th>{{ __('codes.labels.mixing_ratio') }}</th>
                                <th>{{ __('codes.labels.mentions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($code->mixingMatches() as $match)
                                <tr>
                                    <td>
                                        @if ($match->house)
                                            <a href="{{ $match->house->url() }}">{{ $match->house_name }}</a>
                                        @else
                                            {{ $match->house_name }}
                                        @endif
                                        <span class="chip {{ $match->isFar() ? 'chip-soft' : 'chip-gold' }}">{{ $match->stanceLabel() }}</span>
                                    </td>
                                    <td>{{ $match->ratio ?: __('codes.labels.no_ratio') }}</td>
                                    <td>{{ $match->mentions > 1 ? __('codes.labels.mention_two') : __('codes.labels.mention_one') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            @if ($code->note_ar)
                <p class="small muted mt-2" dir="auto">{{ app()->getLocale() === 'en' && $code->note_en ? $code->note_en : $code->note_ar }}</p>
            @endif
        </article>
    @endforeach
</div>

@if ($open->isNotEmpty())
    <h2 class="mt-4">{{ __('codes.labels.open') }} <span class="muted">({{ $open->count() }})</span></h2>
    <p class="small muted" dir="auto">{{ __('codes.labels.open_lead') }}</p>
    <div class="open-codes">
        @foreach ($open as $code)
            <div class="open-code">
                <a href="{{ $code->url() }}"><strong>{{ $code->name() }}</strong></a>
                @if ($code->hasOriginal())
                    <span class="tiny muted" dir="auto">{{ __('codes.labels.original') }}: {{ $code->original_name }}@if ($code->original_house) · {{ $code->original_house }}@endif</span>
                @endif
                @auth
                    <a class="btn btn-plain btn-sm" href="{{ route('questions.create', ['code' => $code->name]) }}">{{ __('codes.labels.ask_code') }}</a>
                @else
                    <a class="btn btn-plain btn-sm" href="{{ route('login') }}">{{ __('codes.labels.ask_code') }}</a>
                @endauth
            </div>
        @endforeach
    </div>
@endif
@endsection
