@extends('layouts.app')

@section('title', $oil->displayName())
{{-- Str::limit(null) comes back null, and @section with a null body opens an
     output buffer that nothing ever closes. Cast so the section always holds
     a string: that stray buffer was the source of the risky tests. --}}
@section('description', (string) \Illuminate\Support\Str::limit((string) $oil->description, 150))

@section('content')
<nav class="small muted"><a href="{{ route('oils.index') }}">{{ __('site.oil.plural') }}</a></nav>

<div class="card mt-2">
    <div class="row-between">
        <div>
            <h1 style="margin-block-end:.3rem">{{ $oil->displayName() }}</h1>
            @if (\App\Models\Setting::flag('views_oils') && $oil->views_count > 0)
                <p class="small muted" style="margin:.35rem 0 0">{{ number_format($oil->views_count) }} مشاهدة</p>
            @endif
            <div class="row">
                @if ($oil->section)
                    <a class="chip chip-gold" href="{{ $oil->section->url() }}">{{ $oil->section->name() }}</a>
                @endif
                @if ($oil->family)<span class="chip">{{ $oil->family }}</span>@endif
                @if ($oil->is_reference)<span class="chip chip-soft">{{ __('site.oil.reference_chip') }}</span>@endif
                @if (($oil->kind ?? 'raw') === 'clone')<span class="chip chip-gold">تركيب مستوحى</span>@endif
                @if ($oil->cas)<span class="chip mono" dir="ltr">{{ $oil->cas }}</span>@endif
                @if ($oil->origin)<span class="chip">{{ $oil->origin }}</span>@endif
                <x-stars :value="$oil->rating_avg" :count="$oil->rating_count" />
            </div>
        </div>
        <div class="stack-sm">
            <x-share :title="$oil->displayName()" />
            @auth
                <a class="btn btn-ghost btn-sm" href="{{ route('formulas.create', ['oil_id' => $oil->id]) }}">{{ __('site.nav.new_formula') }}</a>
            @endauth
        </div>
    </div>
    @if (($oil->kind ?? 'raw') === 'clone')
        <p class="small muted" style="margin:.6rem 0 0" dir="auto">
            @if ($oil->inspired_by && $oil->inspired_by !== $oil->name)
                تركيب (جوكر) مستوحى من عطر <strong>{{ $oil->inspired_by }}</strong>، مش النسخة الأصلية.
                الاسم اللي فوق هو اسم التركيبة زي ما بتتباع في المحلات المصرية، مش منتج من الشركة الأصلية.
            @else
                تركيب (جوكر) على غرار عطر معروف، مش النسخة الأصلية ولا منتج من الشركة اللي عملت العطر الأصلي.
            @endif
        </p>
    @endif
    @if ($oil->description)
        <p class="prose mt-2" dir="auto">{{ $oil->description }}</p>
    @else
        @push('head')
            <meta name="robots" content="noindex,follow">
        @endpush
        @include('partials.oil-blank', ['oil' => $oil])
    @endif
    @if ($oil->sources->isNotEmpty() && app(\App\Services\Settings::class)->on('oil_catalogue_sources'))
        <div class="row small mt-2" style="gap:.4rem;flex-wrap:wrap">
            @foreach ($oil->sources as $source)
                @if (str_starts_with($source->url, 'https://'))
                    <a class="chip chip-soft" href="{{ $source->url }}" rel="nofollow noopener noreferrer">{{ __('site.common.source') }}: {{ $source->platform ?: $source->domain() }}</a>
                @endif
            @endforeach
        </div>
    @endif
</div>

@include('oils._codes', ['oil' => $oil])

@if (($oil->kind ?? 'raw') === 'clone')
    @include('oils._clone-houses', ['cloneHouses' => \App\Support\CloneHouses::for($oil)])
@endif

@if ($oil->is_reference && $oil->offers->isEmpty())
    <section class="card mt-4">
        <div class="row">
            <span class="chip chip-soft">{{ __('site.oil.reference_chip') }}</span>
        </div>
        <h2 class="mt-2" style="margin-block-end:.3rem">{{ __('site.oil.reference_heading') }}</h2>
        <p class="small muted" style="margin:0">{{ __('site.oil.reference_body') }}</p>
        <p class="small mt-2" style="margin:0">{{ __('site.safety.reference_scope') }}</p>
        <p class="small muted mt-2" style="margin:0">{{ __('site.oil.reference_credit') }}</p>
    </section>
@else
<section class="mt-4">
    <div class="section-head">
        <h2>{{ __('site.oil.offers') }}</h2>
        <span class="small muted">{{ __('site.oil.compare_hint') }}</span>
    </div>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>{{ __('site.oil.house') }}</th>
                    <th>{{ __('site.oil.label') }}</th>
                    <th>{{ __('site.oil.size_ml') }}</th>
                    <th>{{ __('site.oil.price') }}</th>
                    <th>{{ __('site.review.rating') }}</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($oil->offers as $offer)
                    <tr>
                        <td>
                            <a href="{{ $offer->house->url() }}">{{ $offer->house->displayName() }}</a>
                            @if ($offer->house->is_verified)<span class="chip chip-ok tiny">{{ __('site.house.verified') }}</span>@endif
                        </td>
                        <td>
                            {{ $offer->label ?: '—' }}
                            @if ($offer->concentration)<span class="chip tiny">{{ $offer->concentration }}</span>@endif
                        </td>
                        <td>{{ $offer->size_ml ?? '—' }}</td>
                        <td>{{ $offer->price !== null ? number_format($offer->price, 2).' '.$offer->currency : '' }}</td>
                        <td><x-stars :value="$offer->rating_avg" :count="$offer->rating_count" /></td>
                        <td>
                            @if ($offer->url)
                                <a class="btn btn-plain btn-sm" href="{{ $offer->url }}" target="_blank" rel="nofollow noopener">↗</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="small muted">{{ __('site.oil.no_offers') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @auth
        <details class="card mt-2">
            <summary style="cursor:pointer">{{ __('site.oil.add_offer') }}</summary>
            <form method="post" action="{{ route('oils.offers.store', $oil->slug) }}" class="mt-2">
                @csrf
                <div class="form-grid">
                    <div class="field">
                        <label for="house_id">{{ __('site.oil.house') }}</label>
                        <select id="house_id" name="house_id" required>
                            @foreach ($houses as $house)
                                <option value="{{ $house->id }}">{{ $house->displayName() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="label">{{ __('site.oil.label') }}</label>
                        <input id="label" type="text" name="label" maxlength="90" dir="auto">
                    </div>
                    <div class="field">
                        <label for="concentration">{{ __('site.oil.concentration') }}</label>
                        <input id="concentration" type="text" name="concentration" maxlength="64" dir="auto">
                    </div>
                    <div class="field">
                        <label for="size_ml">{{ __('site.oil.size_ml') }}</label>
                        <input id="size_ml" type="number" name="size_ml" min="1" max="5000">
                    </div>
                    <div class="field">
                        <label for="price">{{ __('site.oil.price') }} <span class="small muted">(اختياري)</span></label>
                        <input id="price" type="number" step="0.01" name="price" min="0">
                    </div>
                    <div class="field">
                        <label for="currency">{{ __('site.oil.currency') }}</label>
                        <input id="currency" type="text" name="currency" maxlength="8" placeholder="EGP">
                    </div>
                    <div class="field field-full">
                        <label for="url">{{ __('site.oil.url') }}</label>
                        <input id="url" type="url" name="url" maxlength="255">
                    </div>
                    <div class="field field-full">
                        <label for="offer_notes">{{ __('site.oil.offer_notes') }}</label>
                        <textarea id="offer_notes" name="notes" maxlength="1000" dir="auto"></textarea>
                    </div>
                    <input type="text" name="nickname" class="hp-field" tabindex="-1" autocomplete="off" aria-hidden="true">
                    <input type="hidden" name="form_time" value="{{ time() }}">
                </div>
                <button class="btn btn-gold mt-2" type="submit">{{ __('site.actions.save') }}</button>
            </form>
        </details>
    @endauth
</section>
@endif

<x-review-list :reviews="$reviews" :empty="__('site.review.empty')" />
<x-review-form target-type="oil" :target-id="$oil->id" :review="$myReview" />

@if ($sameFamily->isNotEmpty())
    <section class="mt-4">
        <div class="section-head"><h2>{{ __('site.oil.same_family') }}</h2></div>
        <p class="small muted" style="margin-block-start:0">{{ __('site.oil.same_family_hint') }}</p>
        <div class="grid grid-3">
            @foreach ($sameFamily as $sibling)
                <x-oil-card :oil="$sibling" />
            @endforeach
        </div>
    </section>
@endif

@if ($formulas->isNotEmpty())
    <section class="mt-4">
        <div class="section-head"><h2>{{ __('site.oil.used_in') }}</h2></div>
        <div class="grid grid-3">
            @foreach ($formulas as $formula)
                <x-formula-card :formula="$formula" />
            @endforeach
        </div>
        <p class="mt-3"><a class="btn btn-ghost btn-sm" href="{{ route('formulas.index', ['oil_id' => $oil->id]) }}">كل التركيبات اللي فيها {{ $oil->displayName() }}</a></p>
    </section>
@endif
@endsection
