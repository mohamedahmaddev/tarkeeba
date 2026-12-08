@extends('layouts.app')

@section('title', $formula->title)
@section('description', $formula->excerpt(150))

@section('content')
<nav class="small muted"><a href="{{ route('formulas.index') }}">{{ __('site.formula.plural') }}</a></nav>

<div class="card mt-2">
    <div class="row-between">
        <div>
            <h1 style="margin-block-end:.35rem" dir="auto">{{ $formula->title }}</h1>
            <div class="row">
                @if ($formula->section)
                    <a class="chip chip-gold" href="{{ $formula->section->url() }}">{{ $formula->section->name() }}</a>
                @endif
                @if ($formula->oil)
                    <a class="chip" href="{{ $formula->oil->url() }}">{{ $formula->oil->displayName() }}</a>
                @endif
                @if ($formula->accord)<span class="chip">{{ $formula->accord }}</span>@endif
                @if ($formula->is_seeded)<span class="chip chip-rose tiny">{{ __('site.common.seeded') }}</span>@endif
                <x-stars :value="$formula->rating_avg" :count="$formula->rating_count" />
            </div>
            <p class="small muted mt-1">
                <a href="{{ $formula->author->url() }}">{{ $formula->author->name }}</a>
                · {{ $formula->batch_count }} {{ __('site.batch.plural') }}
                · {{ $formula->observation_count }} {{ __('site.observation.plural') }}
                @if ($formula->last_observed_at) · {{ __('site.observation.observed_at') }} {{ $formula->last_observed_at->format('Y-m-d') }} @endif
            </p>
        </div>
        <div class="stack-sm">
            <x-share :title="$formula->title" />
            <x-save-button type="formula" :id="$formula->id" />
            @can('update', $formula)
                <a class="btn btn-ghost btn-sm" href="{{ route('formulas.edit', $formula) }}">{{ __('site.actions.edit') }}</a>
                <a class="btn btn-ghost btn-sm" href="{{ route('batches.create', $formula) }}">{{ __('site.batch.add') }}</a>
            @endcan
        </div>
    </div>
    @if ($formula->summary)
        <p class="prose mt-2" dir="auto">{{ $formula->summary }}</p>
    @endif
    @if ($formula->description)
        <div class="prose mt-2" dir="auto">{!! nl2br(e($formula->description)) !!}</div>
    @endif
</div>

<p class="small muted mt-3" style="margin:0;max-width:70ch">{{ __('site.safety.ratios_body') }}</p>

@if ($experiment)
    <section class="mt-4">
        <div class="section-head">
            <h2><a href="{{ $experiment->url() }}">{{ $experiment->title }}</a></h2>
            <span class="small muted">{{ __('site.batch.compare') }}</span>
        </div>
        @include('experiments._table', ['experiment' => $experiment, 'batches' => $experiment->batches->load('components.unit', 'observations')])
    </section>
@endif

@foreach ($formula->batches as $batch)
    <section class="card mt-4" id="batch-{{ $batch->id }}">
        <div class="row-between">
            <div>
                <h2 style="margin-block-end:.3rem" dir="auto">{{ $batch->labelText() }}</h2>
                <div class="row small muted">
                    @if ($batch->mixed_on)<span>{{ __('site.batch.mixed_on') }} {{ $batch->mixed_on->format('Y-m-d') }}</span>@endif
                    <span>{{ $batch->author->name }}</span>
                    <x-stars :value="$batch->rating_avg" :count="$batch->rating_count" />
                </div>
            </div>
            <div class="stack-sm">
                <a class="btn btn-plain btn-sm" href="{{ $batch->url() }}">{{ __('site.common.details') }}</a>
                @can('update', $formula)
                    <a class="btn btn-ghost btn-sm" href="{{ route('batches.edit', [$formula, $batch]) }}">{{ __('site.batch.edit') }}</a>
                @endcan
            </div>
        </div>

        <h3 class="mt-3">{{ __('site.batch.components') }}</h3>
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
                            <td dir="auto">
                                @if ($component->oil)
                                    <a href="{{ $component->oil->url() }}">{{ $component->oil->displayName() }}</a>
                                @elseif ($component->offer)
                                    {{ $component->name ?: $component->offer->label() }}
                                    <span class="tiny muted">{{ $component->offer->house?->displayName() }}</span>
                                @else
                                    {{ $component->name ?: __('site.misc.not_set') }}
                                @endif
                                @if ($component->note)<div class="tiny muted" dir="auto">{{ $component->note }}</div>@endif
                            </td>
                            <td dir="auto">{{ $component->amountAsWritten() }}</td>
                            <td>{{ $component->percent_derived !== null ? rtrim(rtrim(number_format((float) $component->percent_derived, 2), '0'), '.').'%' : __('site.misc.not_set') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <h3 class="mt-3">{{ __('site.batch.conditions') }}</h3>
        <div class="row small">
            @if ($batch->bottle_size_value)<span class="chip">{{ __('site.batch.bottle_size') }}: {{ rtrim(rtrim(number_format((float) $batch->bottle_size_value, 2), '0'), '.') }} {{ $batch->bottleSizeUnit?->label() }}</span>@endif
            @if ($batch->alcohol_type)<span class="chip">{{ __('site.batch.alcohol_type') }}: {{ $batch->alcohol_type }}</span>@endif
            @if ($batch->alcohol_abv !== null)<span class="chip">{{ __('site.batch.alcohol_abv') }}: {{ rtrim(rtrim(number_format((float) $batch->alcohol_abv, 2), '0'), '.') }}%</span>@endif
            @if ($batch->rest_days !== null)<span class="chip">{{ __('site.batch.rest_days') }}: {{ $batch->rest_days }}</span>@endif
            @if ($batch->storage_place)<span class="chip">{{ __('site.batch.storage_place') }}: {{ $batch->storage_place }}</span>@endif
            @if ($batch->temperature_c !== null)<span class="chip">{{ __('site.batch.temperature') }}: {{ $batch->temperature_c }}°C</span>@endif
            @if ($batch->light_exposure)<span class="chip">{{ __('site.batch.light') }}: {{ $batch->light_exposure }}</span>@endif
            @if ($batch->water_included)<span class="chip">{{ __('site.batch.water') }}</span>@endif
        </div>

        @if ($batch->attributes->isNotEmpty())
            <h3 class="mt-3">{{ __('site.batch.custom_fields') }}</h3>
            <div class="table-wrap">
                <table class="table">
                    <tbody>
                        @foreach ($batch->attributes as $attribute)
                            <tr>
                                <th style="width:40%">{{ $attribute->displayKey() }}</th>
                                <td dir="auto">{{ $attribute->displayValue() }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <h3 class="mt-3">{{ __('site.observation.timeline') }}</h3>
        @forelse ($batch->observations as $observation)
            <div class="review">
                <div class="review-head">
                    <b>{{ $observation->observed_at?->format('Y-m-d') ?? __('site.misc.not_set') }}</b>
                    @if ($observation->days_after_mix !== null)
                        <span class="tiny muted">{{ __('site.observation.days_after', ['days' => $observation->days_after_mix]) }}</span>
                    @endif
                    @if ($observation->longevity_hours !== null)<span class="chip tiny">{{ __('site.observation.longevity') }}: {{ $observation->longevity_hours }}</span>@endif
                    @if ($observation->projection)<span class="chip tiny">{{ __('site.observation.projection') }}: {{ $observation->projection }}</span>@endif
                    @if ($observation->cloudiness)<span class="chip tiny">{{ __('site.observation.cloudiness') }}: {{ __('site.observation.cloudiness_options.'.$observation->cloudiness) }}</span>@endif
                </div>
                <p class="review-body" dir="auto">{{ $observation->verdict }}</p>
            </div>
        @empty
            <p class="small muted">{{ __('site.observation.none') }}</p>
        @endforelse

        @if ($batch->sources->isNotEmpty())
            <h3 class="mt-3">{{ __('site.common.sources') }}</h3>
            <ul class="small" dir="auto">
                @foreach ($batch->sources as $source)
                    <li>
                        <a href="{{ $source->url }}" rel="nofollow noopener" target="_blank">{{ $source->platform ?: $source->domain() }}</a>
                        @if ($source->region) · {{ $source->region }} @endif
                        @if ($source->published_at) · {{ $source->published_at->format('Y-m-d') }} @endif
                    </li>
                @endforeach
            </ul>
        @endif

        @if ($batch->revisions->isNotEmpty())
            <h3 class="mt-3">{{ __('site.batch.revisions') }}</h3>
            <ul class="small muted">
                @foreach ($batch->revisions as $revision)
                    <li>{{ $revision->created_at->format('Y-m-d H:i') }} · {{ $revision->user?->name ?? __('site.misc.not_set') }} · {{ $revision->reason }}</li>
                @endforeach
            </ul>
        @endif

        @if ($loop->first)
            <x-review-form :targetType="'batch'" :targetId="$batch->id" :review="$myReview" />
            <x-review-list :reviews="$reviews" />
        @endif
    </section>
@endforeach

@if ($related->isNotEmpty())
    <section class="mt-4">
        <div class="section-head"><h2>{{ __('site.formula.related') }}</h2></div>
        <div class="grid grid-3">
            @foreach ($related as $item)
                <x-formula-card :formula="$item" />
            @endforeach
        </div>
    </section>
@endif
@endsection
