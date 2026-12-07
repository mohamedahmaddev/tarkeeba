@php
    $locale = app()->getLocale();
    $siteName = $locale === 'en' ? config('site.name_en') : config('site.name_ar');
    $tagline = $locale === 'en' ? config('site.tagline_en') : config('site.tagline_ar');
    $description = $locale === 'en' ? config('site.description_en') : config('site.description_ar');
    $dir = $locale === 'en' ? 'ltr' : 'rtl';
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $dir }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @include('partials.seo')
    <link rel="icon" href="/assets/favicon.svg" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Aref+Ruqaa:wght@400;700&family=Cormorant+Garamond:wght@500;600;700&family=IBM+Plex+Sans+Arabic:wght@300;400;500;600&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/app.css">
    @stack('head')
</head>
<body>
<header class="site-header">
    <div class="container header-inner">
        <a class="brand" href="{{ route('home') }}">
            <span class="brand-name">{{ $siteName }}</span>
            <span class="brand-tag">{{ $tagline }}</span>
        </a>

        <nav class="nav">
            <a href="{{ route('formulas.index') }}" class="{{ request()->routeIs('formulas.*') ? 'active' : '' }}">{{ __('site.nav.formulas') }}</a>
            <a href="{{ route('oils.index') }}" class="{{ request()->routeIs('oils.*') ? 'active' : '' }}">{{ __('site.nav.oils') }}</a>
            <a href="{{ route('sections.index') }}" class="{{ request()->routeIs('sections.*') ? 'active' : '' }}">{{ __('site.nav.sections') }}</a>
            <a href="{{ route('houses.index') }}" class="{{ request()->routeIs('houses.*') ? 'active' : '' }}">{{ __('site.nav.houses') }}</a>
            <a href="{{ route('people.index') }}" class="{{ request()->routeIs('people.*') ? 'active' : '' }}">{{ __('site.nav.people') }}</a>
            <a href="{{ route('locale.update', $locale === 'en' ? 'ar' : 'en') }}" class="chip">{{ __('site.nav.language') }}</a>
        </nav>

        <form class="header-search" action="{{ route('search.index') }}" method="get" role="search">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('site.search.placeholder') }}" aria-label="{{ __('site.search.title') }}">
        </form>

        <div class="row" style="gap:.4rem">
            @auth
                <a class="btn btn-ghost btn-sm" href="{{ auth()->user()->url() }}">{{ __('site.nav.profile') }}</a>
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
            <a href="{{ route('sections.index') }}">{{ __('site.nav.sections') }}</a>
            <a href="{{ route('formulas.index') }}">{{ __('site.nav.formulas') }}</a>
            <a href="{{ route('people.index') }}">{{ __('site.nav.people') }}</a>
            <a href="{{ route('pages.rules') }}">{{ __('site.footer.rules') }}</a>
        </div>
        <div class="tiny">{{ __('site.footer.rights') }}</div>
    </div>
</footer>
<script src="/assets/app.js" defer></script>
@stack('scripts')
</body>
</html>
