@extends('layouts.app')

@section('title', __('qa.form.title'))

@section('content')
<div class="container-narrow">
    <h1>{{ __('qa.form.title') }}</h1>
    <p class="muted">{{ __('qa.form.lead') }}</p>

    @if ($formula)
        <div class="notice notice-soft"><x-icon name="flask" :size="16" /><span>{{ $formula->title }}</span></div>
    @endif

    @if ($alcoholBrand || $alcoholType)
        <div class="notice notice-soft">
            <x-icon name="tag" :size="16" />
            <span>{{ __('site.alcohol.question.about') }}: {{ ($alcoholBrand ?? $alcoholType)->name() }}</span>
        </div>
    @endif

    @if (! empty($codeName))
        <div class="notice notice-soft"><x-icon name="tag" :size="16" /><span>{{ __('codes.labels.code') }}: {{ $codeName }}</span></div>
    @endif

    <x-questions.form
        :question="null"
        :formula-slug="$formula?->slug"
        :code-name="$codeName ?? null"
        :alcohol-brand-slug="$alcoholBrand?->slug"
        :alcohol-type-slug="$alcoholType?->slug" />
</div>
@endsection
