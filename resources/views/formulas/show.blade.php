@extends('layouts.app')

@section('title', $formula->title)
@section('description', $formula->excerpt(150))

@section('content')
<nav class="small muted">
    <a href="{{ route('formulas.index') }}">{{ __('site.formula.plural') }}</a>
    @if ($formula->section)
        › <a href="{{ $formula->section->url() }}">{{ $formula->section->name() }}</a>
    @endif
</nav>

<article class="card mt-2">
    <div class="row-between">
        <div>
            <h1 style="margin-block-end:.4rem">{{ $formula->title }}</h1>
            <div class="row">
                <a class="row small" href="{{ $formula->author->url() }}" style="gap:.45rem">
                    <x-avatar :user="$formula->author" />
                    <span>{{ $formula->author->name }}</span>
                </a>
                <span class="tiny muted">{{ $formula->published_at?->isoFormat('LL') }}</span>
                <span class="tiny muted">{{ $formula->views }} {{ __('site.formula.views') }}</span>
                <x-stars :value="$formula->rating_avg" :count="$formula->rating_count" />
            </div>
        </div>
        <div class="row">
            @if ($formula->section)
                <a class="chip chip-gold" href="{{ $formula->section->url() }}">{{ $formula->section->name() }}</a>
            @endif
            @unless ($formula->isPublished())
                <span class="chip chip-danger">{{ __('site.formula.status_'.$formula->status) }}</span>
            @endunless
            @can('update', $formula)
                <a class="btn btn-plain btn-sm" href="{{ route('formulas.edit', $formula) }}">{{ __('site.actions.edit') }}</a>
            @endcan
            <x-share :title="$formula->title" />
            @can('delete', $formula)
                <form method="post" action="{{ route('formulas.destroy', $formula) }}" onsubmit="return confirm('{{ __('site.actions.confirm') }}')">
                    @csrf @method('DELETE')
                    <button class="btn btn-danger btn-sm" type="submit">{{ __('site.actions.delete') }}</button>
                </form>
            @endcan
        </div>
    </div>

    <hr class="divider">

    <div class="grid grid-4">
        <div class="stat"><b>{{ $formula->oil_percent !== null ? rtrim(rtrim(number_format($formula->oil_percent, 2), '0'), '.').'%' : '—' }}</b><span>{{ __('site.formula.oil_percent') }}</span></div>
        <div class="stat"><b>{{ $formula->alcohol_type ? __('site.alcohol_types.'.$formula->alcohol_type) : '—' }}</b><span>{{ __('site.formula.alcohol_type') }}</span></div>
        <div class="stat"><b>{{ $formula->alcohol_percent !== null ? rtrim(rtrim(number_format($formula->alcohol_percent, 2), '0'), '.').'%' : '—' }}</b><span>{{ __('site.formula.alcohol_percent') }}</span></div>
        <div class="stat"><b>{{ $formula->water_percent !== null ? rtrim(rtrim(number_format($formula->water_percent, 2), '0'), '.').'%' : '—' }}</b><span>{{ __('site.formula.water_percent') }}</span></div>
        <div class="stat"><b>{{ $formula->maceration_days ?? '—' }}</b><span>{{ __('site.formula.maceration') }}</span></div>
    </div>

    @if ($formula->oil)
        <div class="row mt-3">
            <span class="small muted">{{ __('site.formula.oil') }}:</span>
            <a class="chip chip-gold" href="{{ $formula->oil->url() }}">{{ $formula->oil->displayName() }}</a>
        </div>
    @endif

    @if ($formula->ingredients->isNotEmpty())
        <h3 class="mt-3">{{ __('site.formula.ingredients') }}</h3>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>{{ __('site.formula.ingredient_oil') }}</th>
                        <th>{{ __('site.formula.ingredient_percent') }}</th>
                        <th>{{ __('site.formula.ingredient_note') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($formula->ingredients as $ingredient)
                        <tr>
                            <td>
                                @if ($ingredient->oil)
                                    <a href="{{ $ingredient->oil->url() }}">{{ $ingredient->oil->displayName() }}</a>
                                @else
                                    {{ $ingredient->name }}
                                @endif
                            </td>
                            <td>{{ $ingredient->percent !== null ? rtrim(rtrim(number_format($ingredient->percent, 2), '0'), '.').'%' : '—' }}</td>
                            <td class="small muted">{{ $ingredient->note }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    @if ($formula->additives)
        <h3 class="mt-3">{{ __('site.formula.additives') }}</h3>
        <p class="prose" dir="auto">{{ $formula->additives }}</p>
    @endif

    @if ($formula->notes)
        <h3 class="mt-3">{{ __('site.formula.notes') }}</h3>
        <p class="prose" dir="auto">{{ $formula->notes }}</p>
    @endif

    @auth
        <form method="post" action="{{ route('reports.store', ['formula', $formula->id]) }}" class="row mt-3">
            @csrf
            <select name="reason" style="max-width:220px">
                @foreach (__('site.report.reasons') as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </select>
            <button class="btn btn-plain btn-sm" type="submit">{{ __('site.actions.report') }}</button>
        </form>
    @endauth
</article>

<x-review-list :reviews="$reviews" :empty="__('site.review.empty')" />
<x-review-form target-type="formula" :target-id="$formula->id" :review="$myReview" />

@if ($related->isNotEmpty())
    <section class="mt-4">
        <div class="section-head"><h2>{{ __('site.oil.used_in') }}</h2></div>
        <div class="grid grid-3">
            @foreach ($related as $item)
                <x-formula-card :formula="$item" />
            @endforeach
        </div>
    </section>
@endif
@endsection
