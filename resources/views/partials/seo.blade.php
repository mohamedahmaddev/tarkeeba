@php
    $locale = app()->getLocale();
    $siteName = $locale === 'en' ? config('site.name_en') : config('site.name_ar');

    $seoTitle = $seo['title'] ?? trim($__env->yieldContent('title'));
    $seoTitle = $seoTitle !== '' ? $seoTitle : $siteName;
    $fullTitle = $seoTitle === $siteName ? $siteName : $seoTitle.' | '.$siteName;

    $seoDescription = $seo['description'] ?? trim($__env->yieldContent('description'));
    $seoDescription = $seoDescription !== ''
        ? \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/u', ' ', strip_tags($seoDescription))), 158)
        : ($locale === 'en' ? config('site.description_en') : config('site.description_ar'));

    $canonical = $seo['canonical'] ?? url()->current();
    $canonical = preg_replace('/[?&]lang=(ar|en)/', '', $canonical);
    $canonical = rtrim($canonical, '?&');

    $alternate = function (string $lang) use ($canonical) {
        return $canonical.(str_contains($canonical, '?') ? '&' : '?').'lang='.$lang;
    };

    // The ?v= is deliberate: WhatsApp and Facebook cache a link preview for a
    // long time, and a fresh URL is the only way to make them look again.
    $ogImage = $seo['image'] ?? url($locale === 'en' ? '/assets/og-default-en.png' : '/assets/og-default.png').'?v=2';
    $ogType = $seo['type'] ?? 'website';
    $jsonLd = $seo['jsonld'] ?? [];

    $jsonLd = array_merge([[
        '@context' => 'https://schema.org',
        '@type' => 'WebSite',
        'name' => $siteName,
        'url' => url('/'),
        'inLanguage' => $locale,
        'potentialAction' => [
            '@type' => 'SearchAction',
            'target' => url('/search').'?q={search_term_string}',
            'query-input' => 'required name=search_term_string',
        ],
    ]], $jsonLd);
@endphp
<title>{{ $fullTitle }}</title>
<meta name="description" content="{{ $seoDescription }}">
<link rel="canonical" href="{{ $canonical }}">
<link rel="alternate" hreflang="ar" href="{{ $alternate('ar') }}">
<link rel="alternate" hreflang="en" href="{{ $alternate('en') }}">
<link rel="alternate" hreflang="x-default" href="{{ $alternate('ar') }}">
<meta name="robots" content="{{ ($seo['noindex'] ?? false) ? 'noindex, follow' : 'index, follow, max-image-preview:large' }}">

<meta property="og:site_name" content="{{ $siteName }}">
<meta property="og:locale" content="{{ $locale === 'en' ? 'en_US' : 'ar_AR' }}">
<meta property="og:locale:alternate" content="{{ $locale === 'en' ? 'ar_AR' : 'en_US' }}">
<meta property="og:type" content="{{ $ogType }}">
<meta property="og:title" content="{{ $fullTitle }}">
<meta property="og:description" content="{{ $seoDescription }}">
<meta property="og:url" content="{{ $canonical }}">
<meta property="og:image" content="{{ $ogImage }}">
<meta property="og:image:alt" content="{{ $siteName }}">
<meta property="og:image:type" content="image/png">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">

<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $fullTitle }}">
<meta name="twitter:description" content="{{ $seoDescription }}">
<meta name="twitter:image" content="{{ $ogImage }}">

@foreach ($jsonLd as $block)
    <script type="application/ld+json">{!! json_encode($block, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
@endforeach
