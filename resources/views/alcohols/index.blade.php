@extends('layouts.app')

@section('title', __('site.alcohol.title'))

@section('content')
<div class="row-between">
    <div>
        <h1 style="margin-block-end:.2rem">{{ __('site.alcohol.title') }}</h1>
        <p class="muted" style="margin:0;max-width:70ch">{{ __('site.alcohol.intro') }}</p>
    </div>
</div>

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
        </article>
    @endforeach
</div>
@endsection
