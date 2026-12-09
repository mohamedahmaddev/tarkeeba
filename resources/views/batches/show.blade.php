@extends('layouts.app')

@section('title', $formula->title.' · '.$batch->labelText())
@section('description', \Illuminate\Support\Str::limit((string) $formula->summary, 150))

@section('content')
<nav class="small muted">
    <a href="{{ route('formulas.index') }}">{{ __('site.formula.plural') }}</a> ·
    <a href="{{ $formula->url() }}">{{ $formula->title }}</a>
</nav>

<div class="card mt-2">
    <div class="row-between">
        <div>
            <h1 style="margin-block-end:.3rem" dir="auto">{{ $batch->labelText() }}</h1>
            <p class="small muted">
                <a href="{{ $batch->author->url() }}">{{ $batch->author->name }}</a>
                @if ($batch->mixed_on) · {{ __('site.batch.mixed_on') }} {{ $batch->mixed_on->format('Y-m-d') }} @endif
                @if ($batch->is_seeded) · <span class="chip chip-rose tiny">{{ __('site.common.seeded') }}</span> @endif
            </p>
            <div class="row">
                <x-stars :value="$batch->rating_avg" :count="$batch->rating_count" />
            </div>
        </div>
        <div class="stack-sm">
            <x-share :title="$formula->title.' · '.$batch->labelText()" />
            @can('update', $formula)
                <a class="btn btn-ghost btn-sm" href="{{ route('batches.edit', [$formula, $batch]) }}">{{ __('site.batch.edit') }}</a>
            @endcan
        </div>
    </div>
</div>

<section class="card mt-4">
    <h2>{{ __('site.batch.components') }}</h2>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>{{ __('site.batch.role') }}</th>
                    <th>{{ __('site.batch.component_name') }}</th>
                    <th>{{ __('site.batch.amount') }}</th>
                    <th>{{ __('site.batch.share') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($batch->components as $component)
                    <tr>
                        <td><span class="chip tiny">{{ $component->roleLabel() }}</span></td>
                        <td dir="auto">{{ $component->name ?: $component->oil?->displayName() ?: $component->offer?->label() ?: __('site.misc.not_set') }}</td>
                        <td dir="auto">{{ $component->amountAsWritten() }}</td>
                        <td>{{ $component->percent_derived !== null ? rtrim(rtrim(number_format((float) $component->percent_derived, 2), '0'), '.').'%' : __('site.misc.not_set') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <h2 class="mt-4">{{ __('site.batch.conditions') }}</h2>
    <div class="row small">
        @if ($batch->alcohol_type)<span class="chip">{{ __('site.batch.alcohol_type') }}: {{ $batch->alcohol_type }}</span>@endif
        @if ($batch->alcohol_abv !== null)<span class="chip">{{ __('site.batch.alcohol_abv') }}: {{ $batch->alcohol_abv }}%</span>@endif
        @if ($batch->rest_days !== null)<span class="chip">{{ __('site.batch.rest_days') }}: {{ $batch->rest_days }}</span>@endif
        @if ($batch->storage_place)<span class="chip">{{ __('site.batch.storage_place') }}: {{ $batch->storage_place }}</span>@endif
        @if ($batch->temperature_c !== null)<span class="chip">{{ __('site.batch.temperature') }}: {{ $batch->temperature_c }}°C</span>@endif
        @if ($batch->light_exposure)<span class="chip">{{ __('site.batch.light') }}: {{ $batch->light_exposure }}</span>@endif
    </div>

    @if ($batch->attributes->isNotEmpty())
        <h2 class="mt-4">{{ __('site.batch.custom_fields') }}</h2>
        <div class="table-wrap">
            <table class="table">
                <tbody>
                    @foreach ($batch->attributes as $attribute)
                        <tr><th style="width:40%">{{ $attribute->displayKey() }}</th><td dir="auto">{{ $attribute->displayValue() }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>

<section class="card mt-4">
    <h2>{{ __('site.observation.timeline') }}</h2>
    @forelse ($batch->observations as $observation)
        <div class="review">
            <div class="review-head">
                <b>{{ $observation->observed_at?->format('Y-m-d') ?? __('site.misc.not_set') }}</b>
                @if ($observation->days_after_mix !== null)<span class="tiny muted">{{ __('site.observation.days_after', ['days' => $observation->days_after_mix]) }}</span>@endif
                @if ($observation->longevity_hours !== null)<span class="chip tiny">{{ __('site.observation.longevity') }}: {{ $observation->longevity_hours }}</span>@endif
                @if ($observation->projection)<span class="chip tiny">{{ __('site.observation.projection') }}: {{ $observation->projection }}</span>@endif
                @if ($observation->would_repeat !== null)<span class="chip tiny">{{ __('site.observation.would_repeat') }}: {{ $observation->would_repeat ? __('site.common.yes') : __('site.common.no') }}</span>@endif
            </div>
            <p class="review-body" dir="auto">{{ $observation->verdict }}</p>
        </div>
    @empty
        <p class="small muted">{{ __('site.observation.none') }}</p>
    @endforelse

    @auth
        <form method="post" action="{{ route('observations.store', [$formula, $batch]) }}" class="card card-tight mt-3">
            @csrf
            <h3>{{ __('site.observation.add') }}</h3>
            <div class="form-grid">
                <div class="field">
                    <label for="observed_at">{{ __('site.observation.observed_at') }}</label>
                    <input id="observed_at" type="date" name="observed_at" value="{{ now()->toDateString() }}">
                </div>
                <div class="field">
                    <label for="longevity_hours">{{ __('site.observation.longevity') }}</label>
                    <input id="longevity_hours" type="number" step="0.5" min="0" max="72" name="longevity_hours">
                </div>
                <div class="field">
                    <label for="projection">{{ __('site.observation.projection') }}</label>
                    <input id="projection" type="number" min="1" max="5" name="projection">
                </div>
                <div class="field">
                    <label for="cloudiness">{{ __('site.observation.cloudiness') }}</label>
                    <select id="cloudiness" name="cloudiness">
                        <option value="">—</option>
                        @foreach (__('site.observation.cloudiness_options') as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field field-full">
                    <label for="verdict">{{ __('site.observation.verdict') }}</label>
                    <x-solvent-warning />
                    <textarea id="verdict" name="verdict" maxlength="2000" dir="auto"></textarea>
                </div>
            </div>
            <button class="btn btn-gold mt-2" type="submit">{{ __('site.common.save') }}</button>
        </form>
    @endauth
</section>

@if ($batch->sources->isNotEmpty())
    <section class="card mt-4">
        <h2>{{ __('site.common.sources') }}</h2>
        <ul class="small" dir="auto">
            @foreach ($batch->sources as $source)
                <li>
                    <a href="{{ $source->url }}" rel="nofollow noopener" target="_blank">{{ $source->platform ?: $source->domain() }}</a>
                    @if ($source->region) · {{ $source->region }} @endif
                    @if ($source->published_at) · {{ $source->published_at->format('Y-m-d') }} @endif
                </li>
            @endforeach
        </ul>
    </section>
@endif

@if ($batch->revisions->isNotEmpty())
    <section class="card mt-4">
        <h2>{{ __('site.batch.revisions') }}</h2>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>{{ __('site.common.date') }}</th><th>{{ __('site.batch.revision_by') }}</th><th>{{ __('site.batch.notes') }}</th></tr></thead>
                <tbody>
                    @foreach ($batch->revisions as $revision)
                        <tr>
                            <td>{{ $revision->created_at->format('Y-m-d H:i') }}</td>
                            <td>{{ $revision->user?->name ?? __('site.misc.not_set') }}</td>
                            <td dir="auto">
                                {{ $revision->reason ?: __('site.misc.not_set') }}
                                <details class="small muted">
                                    <summary>{{ __('site.common.details') }}</summary>
                                    <pre class="small" dir="ltr" style="white-space:pre-wrap">{{ json_encode($revision->snapshot, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) }}</pre>
                                </details>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endif

<x-review-form :targetType="'batch'" :targetId="$batch->id" :review="$myReview" />
<x-review-list :reviews="$reviews" />
@endsection
