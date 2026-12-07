@extends('layouts.app')

@section('title', __('site.sections.title'))

@section('content')
<h1>{{ __('site.sections.title') }}</h1>
<p class="muted">{{ __('site.home.hero_sub') }}</p>

<div class="stack mt-3">
    @foreach ($sections as $section)
        <section class="card">
            <div class="row-between">
                <div class="row" style="gap:.7rem">
                    <x-section-badge :section="$section" />
                    <div>
                        <h2 style="margin:0"><a href="{{ $section->url() }}" style="color:var(--text)">{{ $section->name() }}</a></h2>
                        <p class="small muted" style="margin:0">{{ $section->description() }}</p>
                    </div>
                </div>
                <a class="btn btn-ghost btn-sm" href="{{ $section->url() }}">{{ __('site.actions.read_more') }}</a>
            </div>

            @if ($section->children->isNotEmpty())
                <hr class="divider">
                <div class="grid grid-4">
                    @foreach ($section->children as $child)
                        <a class="tile" href="{{ $child->url() }}">
                            <div class="tile-name" style="font-size:1.05rem">{{ $child->name() }}</div>
                            <p class="tile-desc">{{ \Illuminate\Support\Str::limit($child->description(), 70) }}</p>
                            <span class="chip">{{ __('site.sections.formulas_count', ['count' => $child->formulas()->published()->count()]) }}</span>
                        </a>
                    @endforeach
                </div>
            @endif
        </section>
    @endforeach
</div>
@endsection
