@extends('layouts.app')
@section('title', __('site.sections.title'))
@section('content')
<h1>{{ __('site.sections.title') }}</h1>
<p class="muted">{{ __('site.sections.directory_intro') }}</p>
@inject('settings', \App\Services\Settings::class)
<nav aria-label="{{ __('site.sections.quick_links') }}" class="row mt-2" style="gap:.5rem;flex-wrap:wrap">
    <a class="btn btn-ghost btn-sm" href="{{ route('questions.index') }}">{{ __('qa.nav.questions') }}</a>
    @if ($settings->on('section_formulas'))<a class="btn btn-ghost btn-sm" href="{{ route('formulas.index') }}">{{ __('site.formula.plural') }}</a>@endif
    @if ($settings->on('section_oils'))<a class="btn btn-ghost btn-sm" href="{{ route('oils.index') }}">{{ __('site.oil.plural') }}</a>@endif
</nav>
<div class="grid mt-3" style="align-items:start;grid-template-columns:repeat(auto-fit,minmax(min(100%,440px),1fr))">
    @forelse ($groups as $group)
        @php($section = $group['section'])
        <section class="card stack-sm">
            <div class="row" style="gap:.65rem">
                <x-section-badge :section="$section" />
                <h2 style="margin:0"><a href="{{ $section->url() }}">{{ $section->name() }}</a></h2>
            </div>
            @if ($section->description())<p class="muted" style="margin:.35rem 0">{{ $section->description() }}</p>@endif
            <div class="row small" style="gap:.4rem;flex-wrap:wrap">
                @if ($settings->on('section_formulas') && $group['formulas'] > 0)<a class="chip" href="{{ route('formulas.index', ['section' => $section->slug]) }}">{{ __('site.sections.formulas_count', ['count' => $group['formulas']]) }}</a>@endif
                @if ($settings->on('section_oils') && $group['oils'] > 0)<a class="chip" href="{{ route('oils.index', ['section' => $section->slug]) }}">{{ __('site.sections.oils_count', ['count' => $group['oils']]) }}</a>@endif
            </div>
            @if ($group['children']->isNotEmpty())
                <h3 class="small" style="margin:.65rem 0 .25rem">{{ __('site.sections.subsections') }}</h3>
                <ul class="stack-sm" style="margin:0;padding-inline-start:1.1rem">
                    @foreach ($group['children'] as $child)
                        <li class="small"><a href="{{ $child['section']->url() }}">{{ $child['section']->name() }}</a></li>
                    @endforeach
                </ul>
            @endif
        </section>
    @empty
        <p>{{ __('site.sections.empty') }}</p>
    @endforelse
</div>
@endsection
