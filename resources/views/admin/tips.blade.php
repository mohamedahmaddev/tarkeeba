@extends('layouts.app')

@section('title', __('site.tips.admin_title'))

@section('content')
<h1>{{ __('site.tips.admin_title') }}</h1>
<p class="muted" style="max-width:70ch">{{ __('site.tips.admin_intro') }}</p>

@if (session('status'))
    <div class="notice notice-soft">{{ session('status') }}</div>
@endif

<div class="card mt-3">
    <h3>{{ __('site.tips.add') }}</h3>
    <form method="post" action="{{ route('admin.tips.store') }}">
        @csrf
        <div class="field">
            <label for="topic">{{ __('site.tips.topic') }}</label>
            <select id="topic" name="topic" required>
                @foreach ($topics as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="body">{{ __('site.tips.body') }}</label>
            <textarea id="body" name="body" rows="2" required minlength="10" maxlength="400" dir="auto"></textarea>
            <div class="tiny muted">{{ __('site.tips.body_hint') }}</div>
        </div>
        <div class="field">
            <label for="source_url">{{ __('site.tips.source_url') }}</label>
            <input id="source_url" name="source_url" maxlength="500" placeholder="https://">
            <div class="tiny muted">{{ __('site.tips.source_hint') }}</div>
        </div>
        <div class="field">
            <label for="source_label">{{ __('site.tips.source_label') }}</label>
            <input id="source_label" name="source_label" maxlength="200" dir="auto">
        </div>
        <div class="field">
            <label for="position">{{ __('site.tips.position') }}</label>
            <input id="position" name="position" type="number" min="0" max="999" value="0">
        </div>
        <input type="hidden" name="is_published" value="1">
        <button class="btn btn-gold" type="submit">{{ __('site.tips.add') }}</button>
    </form>
</div>

@foreach ($groups as $topic => $tips)
    <section class="mt-4">
        <div class="section-head"><h2>{{ __('site.tips.topics.'.$topic) }}</h2></div>
        @foreach ($tips as $tip)
            <form class="card mt-2" method="post" action="{{ route('admin.tips.update', $tip) }}">
                @csrf @method('patch')
                <div class="row" style="gap:.5rem;flex-wrap:wrap">
                    <select name="topic" required>
                        @foreach ($topics as $key => $label)
                            <option value="{{ $key }}" @selected($tip->topic === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <input name="position" type="number" min="0" max="999" value="{{ $tip->position }}" style="max-width:6rem">
                    <label class="tiny"><input type="checkbox" name="is_published" value="1" @checked($tip->is_published)> {{ __('site.tips.published') }}</label>
                </div>
                <div class="field">
                    <textarea name="body" rows="2" required minlength="10" maxlength="400" dir="auto">{{ $tip->body }}</textarea>
                </div>
                <div class="field">
                    <input name="source_url" value="{{ $tip->source_url }}" maxlength="500" placeholder="https://">
                </div>
                <div class="field">
                    <input name="source_label" value="{{ $tip->source_label }}" maxlength="200" dir="auto">
                </div>
                <div class="row" style="gap:.5rem">
                    <button class="btn btn-plain btn-sm" type="submit">{{ __('site.actions.save') }}</button>
                </div>
            </form>
            <form method="post" action="{{ route('admin.tips.destroy', $tip) }}" onsubmit="return confirm('{{ __('site.tips.delete_confirm') }}')">
                @csrf @method('delete')
                <button class="btn btn-plain btn-sm" type="submit">{{ __('site.actions.delete') }}</button>
            </form>
        @endforeach
    </section>
@endforeach
@endsection
