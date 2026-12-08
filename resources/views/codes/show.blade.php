@extends('layouts.app')

@section('title', $code->name())

@section('content')
<nav class="small muted"><a href="{{ route('codes.index') }}">{{ __('codes.labels.back') }}</a></nav>

<article class="card mt-2">
    <h1 style="margin-block-end:.3rem">{{ $code->name() }}</h1>
    <span class="chip chip-soft">{{ $code->evidenceLabel() }}</span>

    @if ($code->note_ar)
        <p class="prose mt-2" dir="auto">{{ app()->getLocale() === 'en' && $code->note_en ? $code->note_en : $code->note_ar }}</p>
    @endif

    @if ($code->matches->isNotEmpty())
        <div class="table-wrap mt-2">
            <table class="table">
                <thead>
                    <tr>
                        <th>{{ __('codes.labels.house') }}</th>
                        <th>{{ __('codes.labels.ratio') }}</th>
                        <th>{{ __('codes.labels.mentions') }}</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($code->matches as $match)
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
    @else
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
