@extends('layouts.app')

@section('title', $code->name())

@section('content')
<nav class="small muted"><a href="{{ route('codes.index') }}">{{ __('codes.labels.back') }}</a></nav>

<article class="card mt-2">
    <h1 style="margin-block-end:.3rem">{{ $code->name() }}</h1>
    <span class="chip chip-soft">{{ $code->evidenceLabel() }}</span>

    @if ($code->hasOriginal())
        <div class="notice notice-soft mt-2" dir="auto">
            <span>
                {{ __('codes.labels.original') }}:
                <strong>{{ $code->original_name }}</strong>@if ($code->original_house) · {{ $code->original_house }}@endif
                @if ($code->original_source)
                    · <a href="{{ $code->original_source }}" target="_blank" rel="nofollow noopener">{{ __('codes.labels.original_source') }} ↗</a>
                @endif
            </span>
        </div>
        <p class="tiny muted" dir="auto">{{ __('codes.labels.original_note') }}</p>
    @endif

    @if ($code->note_ar)
        <p class="prose mt-2" dir="auto">{{ app()->getLocale() === 'en' && $code->note_en ? $code->note_en : $code->note_ar }}</p>
    @endif

    @inject('settings', \App\Services\Settings::class)
    @if ($code->hasPoll() && $settings->on('codes_numbers_note'))
        <div class="notice notice-soft" dir="auto">
            <x-icon name="alert" :size="16" />
            <span>{{ __('codes.numbers.lead') }}</span>
        </div>

        <h2 class="code-sub">{{ __('codes.labels.poll') }}@if ($code->poll_options) <span class="muted">· {{ __('codes.labels.poll_options', ['count' => $code->poll_options]) }}</span>@endif @if ($code->poll_sample) <span class="muted">· {{ $code->poll_sample }}</span>@endif</h2>
        <p class="small muted" dir="auto">{{ __('codes.numbers.poll_note') }}</p>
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
        <h2 class="code-sub">{{ __('codes.labels.mixing') }}</h2>
        <p class="small muted" dir="auto">{{ __('codes.numbers.mixing_note') }}</p>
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
                            </td>
                            <td>{{ $match->ratio ?: __('codes.labels.no_ratio') }}</td>
                            <td>{{ $match->mentions > 1 ? __('codes.labels.mention_two') : __('codes.labels.mention_one') }}</td>
                            <td>
                                <span class="chip {{ $match->isFar() ? 'chip-soft' : 'chip-gold' }}">{{ $match->stanceLabel() }}</span>
                                @if ($match->note_ar)
                                    <div class="tiny muted" dir="auto">{{ app()->getLocale() === 'en' && $match->note_en ? $match->note_en : $match->note_ar }}</div>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    @if (! $code->hasPoll() && $code->mixingMatches()->isEmpty())
        <p class="small muted mt-2" dir="auto">{{ $code->evidenceHint() }}</p>
    @endif

    <div class="row mt-3" style="gap:.5rem;flex-wrap:wrap">
        @auth
            <a class="btn btn-gold btn-sm" href="{{ route('questions.create', ['code' => $code->name]) }}">{{ __('codes.labels.ask_code') }}</a>
        @else
            <a class="btn btn-gold btn-sm" href="{{ route('login') }}">{{ __('codes.labels.ask_code') }}</a>
        @endauth
        <a class="btn btn-plain btn-sm" href="{{ route('guide.troubleshooting') }}">{{ __('codes.labels.guide') }}</a>
    </div>

    <p class="tiny muted mt-3" dir="auto">{{ __('codes.source') }}</p>
</article>

@if ($related->isNotEmpty())
    <section class="mt-4">
        <div class="section-head"><h2>{{ __('codes.labels.all') }}</h2></div>
        <div class="row" style="gap:.4rem;flex-wrap:wrap">
            @foreach ($related as $item)
                <a class="chip chip-soft" href="{{ $item->url() }}">{{ $item->name() }}</a>
            @endforeach
        </div>
    </section>
@endif
@endsection
