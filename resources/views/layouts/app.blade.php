@php
    $locale = app()->getLocale();
    $siteName = $locale === 'en' ? config('site.name_en') : config('site.name_ar');
    $tagline = $locale === 'en' ? config('site.tagline_en') : config('site.tagline_ar');
    $description = $locale === 'en' ? config('site.description_en') : config('site.description_ar');
    $dir = $locale === 'en' ? 'ltr' : 'rtl';

    // Theme: an explicit ?theme= wins for that page load, otherwise the
    // stored choice, otherwise dark. The inline script below re-applies the
    // stored choice before paint so there is no flash of the wrong theme.
    $requestedTheme = request()->string('theme')->toString();
    $theme = in_array($requestedTheme, ['light', 'dark'], true)
        ? $requestedTheme
        : (in_array(request()->cookie('theme'), ['light', 'dark'], true) ? request()->cookie('theme') : 'dark');
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $dir }}" data-theme="{{ $theme }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @include('partials.seo')
    <link rel="icon" href="/assets/favicon.svg" type="image/svg+xml">
    <link rel="icon" type="image/png" sizes="192x192" href="/brand/icon-192.png">
    <link rel="apple-touch-icon" href="/brand/apple-touch-icon.png">
    <meta name="theme-color" content="#14201C">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@300;400;500;600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/app.css?v={{ filemtime(public_path('assets/app.css')) }}">
    <script>
        (function () {
            try {
                var stored = localStorage.getItem('tarkeeba-theme');
                if (stored === 'light' || stored === 'dark') {
                    document.documentElement.setAttribute('data-theme', stored);
                }
            } catch (error) {}
        })();
    </script>
    @stack('head')
</head>
<body>
<div class="aurora" aria-hidden="true"></div>
<header class="site-header">
    <div class="container header-inner">
        <a class="brand" href="{{ route('home') }}" aria-label="{{ $siteName }}">
            <svg class="brand-mark" viewBox="0 0 100 100" aria-hidden="true" focusable="false">
                <path d="M 90 50 L 70 84.64 L 30 84.64 L 10 50 L 30 15.36 L 70 15.36 Z" fill="none" stroke="currentColor" stroke-width="7" stroke-linejoin="round"/>
                <path d="M 50 35 C 55.86 43.68 59.77 52.98 59.77 56.23 A 9.77 9.77 0 0 1 40.23 56.23 C 40.23 52.98 44.14 43.68 50 35 Z" fill="var(--brand-drop)"/>
            </svg>
            <span class="brand-text">
                <span class="brand-name">{{ $siteName }}</span>
                <span class="brand-tag">{{ $tagline }}</span>
            </span>
        </a>

        @inject('settings', \App\Services\Settings::class)
        <nav class="nav">
            <a href="{{ route('questions.index') }}" class="{{ request()->routeIs('questions.*') ? 'active' : '' }}">{{ __('qa.nav.questions') }}</a>
            @if ($settings->on('section_codes'))
            <a href="{{ route('codes.index') }}" class="{{ request()->routeIs('codes.*') ? 'active' : '' }}">{{ __('codes.nav') }}</a>
            @endif
            @if ($settings->on('section_formulas'))
            <a href="{{ route('formulas.index') }}" class="{{ request()->routeIs('formulas.*') ? 'active' : '' }}">{{ __('site.nav.formulas') }}</a>
            @endif
            @if ($settings->on('section_oils'))
            <a href="{{ route('oils.index') }}" class="{{ request()->routeIs('oils.*') ? 'active' : '' }}">{{ __('site.nav.oils') }}</a>
            @endif
            @if ($settings->on('section_alcohols'))
            <a href="{{ route('alcohols.index') }}" class="{{ request()->routeIs('alcohols.*') ? 'active' : '' }}">{{ __('site.nav.alcohols') }}</a>
            @endif
            @if ($settings->on('section_tips'))
            <a href="{{ route('tips.index') }}" class="{{ request()->routeIs('tips.*') ? 'active' : '' }}">{{ __('site.tips.title') }}</a>
            @endif
            @if ($settings->on('section_sections'))
            <a href="{{ route('sections.index') }}" class="{{ request()->routeIs('sections.*') ? 'active' : '' }}">{{ __('site.nav.sections') }}</a>
            @endif
            @if ($settings->on('section_houses'))
            <a href="{{ route('houses.index') }}" class="{{ request()->routeIs('houses.*') ? 'active' : '' }}">{{ __('site.nav.houses') }}</a>
            @endif
            @if ($settings->on('section_traders'))
            <a href="{{ route('traders.index') }}" class="{{ request()->routeIs('traders.*') ? 'active' : '' }}">{{ __('site.nav.traders') }}</a>
            @endif
            @if ($settings->on('section_tags'))
            <a href="{{ route('tags.index') }}" class="{{ request()->routeIs('tags.*') ? 'active' : '' }}">{{ __('qa.nav.tags') }}</a>
            @endif
            @if ($settings->on('section_people'))
            <a href="{{ route('people.index') }}" class="{{ request()->routeIs('people.*') ? 'active' : '' }}">{{ __('site.nav.people') }}</a>
            @endif
            <button type="button" class="theme-toggle" data-theme-toggle
                    aria-label="{{ __('site.theme.toggle') }}" title="{{ __('site.theme.toggle') }}">
                <span class="theme-icon-dark"><x-icon name="moon" :size="16" /></span>
                <span class="theme-icon-light"><x-icon name="sun" :size="16" /></span>
            </button>
            <a href="{{ route('locale.update', $locale === 'en' ? 'ar' : 'en') }}" class="chip">{{ __('site.nav.language') }}</a>
        </nav>

        <form class="header-search" action="{{ route('search.index') }}" method="get" role="search">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('site.search.placeholder') }}" aria-label="{{ __('site.search.title') }}">
        </form>

        <div class="row" style="gap:.4rem">
            @auth
                @php $unread = auth()->user()->unreadAlertsCount(); @endphp
                <a class="btn btn-plain btn-sm" href="{{ route('notifications.index') }}">
                    <x-icon name="message" :size="15" />
                    {{ __('site.notify.short') }}@if ($unread > 0) ({{ $unread }})@endif
                </a>
                <a class="btn btn-ghost btn-sm" href="{{ route('saved.index') }}">{{ __('site.save.short') }}</a>
                <a class="btn btn-ghost btn-sm" href="{{ auth()->user()->url() }}">{{ __('site.nav.profile') }}</a>
                @if (app(\App\Services\CommunityReview::class)->allowed(auth()->user()))
                    <a class="btn btn-plain btn-sm" href="{{ route('community-review.index') }}">{{ __('site.community_review.title') }}</a>
                @endif
                @if (auth()->user()->isAdmin())
                    <a class="btn btn-plain btn-sm" href="{{ route('admin.dashboard') }}">{{ __('site.nav.admin') }}</a>
                @endif
                <form action="{{ route('logout') }}" method="post">
                    @csrf
                    <button class="btn btn-plain btn-sm" type="submit">{{ __('site.nav.logout') }}</button>
                </form>
            @else
                <a class="btn btn-plain btn-sm" href="{{ route('login') }}">{{ __('site.nav.login') }}</a>
                <a class="btn btn-gold btn-sm" href="{{ route('register') }}">{{ __('site.nav.register') }}</a>
            @endauth
        </div>
    </div>
</header>

<main class="container" style="padding-block: 1.5rem 2rem">
    <x-flash />
    @yield('content')
</main>

<footer class="site-footer">
    <div class="container footer-inner">
        <div>
            <strong style="font-family: var(--font-display); font-size: 1.15rem; color: var(--text)">{{ $siteName }}</strong>
            <div class="small">{{ $tagline }}</div>
        </div>
        <div class="row small">
            @if ($settings->on('section_sections'))
            <a href="{{ route('sections.index') }}">{{ __('site.nav.sections') }}</a>
            @endif
            @if ($settings->on('section_formulas'))
            <a href="{{ route('formulas.index') }}">{{ __('site.nav.formulas') }}</a>
            @endif
            <a href="{{ route('questions.index') }}">{{ __('qa.nav.questions') }}</a>
            @if ($settings->on('section_tips'))
            <a href="{{ route('tips.index') }}">{{ __('site.tips.title') }}</a>
            @endif
            @if ($settings->on('section_people'))
            <a href="{{ route('people.index') }}">{{ __('site.nav.people') }}</a>
            @endif
            <a href="{{ route('pages.areas') }}">مناطق العطور</a>
            <a href="{{ route('makers.index') }}">المحلات والتجار</a>
            <a href="{{ route('pages.rules') }}">{{ __('site.footer.rules') }}</a>
            <a href="{{ route('pages.credits') }}">{{ __('site.credits.title') }}</a>
        </div>
        <div class="tiny">{{ __('site.footer.rights') }}</div>
    </div>
</footer>
<script src="/assets/app.js?v={{ filemtime(public_path('assets/app.js')) }}" defer></script>
@stack('scripts')
</body>
</html>
