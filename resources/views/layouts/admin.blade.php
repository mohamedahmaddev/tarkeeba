@extends('layouts.app')

@section('content')
<div class="admin-shell">
    <nav class="admin-nav">
        <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">{{ __('site.admin.dashboard') }}</a>
        <a href="{{ route('admin.questions.index') }}" class="{{ request()->routeIs('admin.questions.*') ? 'active' : '' }}">{{ __('site.admin.questions') }}</a>
        <a href="{{ route('admin.export.index') }}" class="{{ request()->routeIs('admin.export.*') ? 'active' : '' }}">{{ __('site.admin.export') }}</a>
        <a href="{{ route('admin.formulas.index') }}" class="{{ request()->routeIs('admin.formulas.*') ? 'active' : '' }}">{{ __('site.admin.formulas') }}</a>
        <a href="{{ route('admin.reviews.index') }}" class="{{ request()->routeIs('admin.reviews.*') ? 'active' : '' }}">{{ __('site.admin.reviews') }}</a>
        <a href="{{ route('admin.reports.index') }}" class="{{ request()->routeIs('admin.reports.*') ? 'active' : '' }}">{{ __('site.admin.reports') }}</a>
        @if (app(\App\Services\Settings::class)->on('post_edit_suggestions'))
            <a href="{{ route('admin.post-edits.index') }}">{{ __('site.post_edits.queue') }}</a>
        @endif
        <a href="{{ route('admin.users.index') }}" class="{{ request()->routeIs('admin.users.*') ? 'active' : '' }}">{{ __('site.admin.users') }}</a>
        <a href="{{ route('admin.sections.index') }}" class="{{ request()->routeIs('admin.sections.*') ? 'active' : '' }}">{{ __('site.admin.sections') }}</a>
        <a href="{{ route('admin.houses.index') }}" class="{{ request()->routeIs('admin.houses.*') ? 'active' : '' }}">{{ __('site.admin.houses') }}</a>
        <a href="{{ route('admin.makers.index') }}" class="{{ request()->routeIs('admin.makers.*') ? 'active' : '' }}">{{ __('site.admin.traders') }}</a>
        <a href="{{ route('admin.settings.index') }}" class="{{ request()->routeIs('admin.settings.*') ? 'active' : '' }}">{{ __('site.admin.settings') }}</a>
    </nav>
    <div>
        <h1 style="margin-block-end:1rem">{{ __('site.admin.title') }}</h1>
        @yield('admin')
    </div>
</div>
@endsection
