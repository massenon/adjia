@php
    $seoTitle = html_entity_decode(trim($__env->yieldContent('title')), ENT_QUOTES) ?: 'Accueil';
    $seoSite = $allsettings['app_title'] ?? config('app.name');
    $seoFullTitle = $seoTitle . ' | ' . $seoSite;
    $seoDesc = html_entity_decode(trim($__env->yieldContent('description')), ENT_QUOTES) ?: ($allsettings['meta_description'] ?? '');
    $seoImage = trim($__env->yieldContent('og_image')) ?: asset('frontend/amerce/images/og/adjia-og-1200x630.jpg');
    $seoImageIsDefault = str_contains($seoImage, '/images/og/');
    $seoCanonical = trim($__env->yieldContent('canonical')) ?: url()->current();
    $assetV = fn (string $file) => asset($file) . '?v=' . filemtime(public_path($file));
    $social = getSocialLink();
    $sameAs = $social ? array_values(array_filter([$social->Facebook ?? null, $social->Instagram ?? null], 'filled')) : [];
    $sameAs = array_map(fn ($u) => preg_match('#^https?://#i', $u) ? $u : 'https://' . ltrim($u, '/'), $sameAs);
@endphp
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $seoFullTitle }}</title>
    <meta name="description" content="{{ \Illuminate\Support\Str::limit(strip_tags($seoDesc), 160, '') }}">
    <meta name="keywords" content="@yield('keywords')">
    <meta name="author" content="{{ $allsettings['meta_author'] ?? $seoSite }}">
    <meta name="robots" content="@yield('robots', 'index,follow')">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#986848">
    <link rel="canonical" href="{{ $seoCanonical }}">
    <link rel="alternate" href="{{ $seoCanonical }}" hreflang="fr-FR">
    <link rel="alternate" href="{{ $seoCanonical }}" hreflang="x-default">
    @stack('head_links')

    {{-- Open Graph / Twitter dynamiques --}}
    <meta property="og:site_name" content="{{ $seoSite }}">
    <meta property="og:locale" content="fr_FR">
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:title" content="{{ $seoFullTitle }}">
    <meta property="og:description" content="{{ \Illuminate\Support\Str::limit(strip_tags($seoDesc), 200, '') }}">
    <meta property="og:url" content="{{ $seoCanonical }}">
    <meta property="og:image" content="{{ $seoImage }}">
    <meta property="og:image:alt" content="{{ $seoFullTitle }}">
    @if ($seoImageIsDefault)
        <meta property="og:image:width" content="1200">
        <meta property="og:image:height" content="630">
    @endif
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $seoFullTitle }}">
    <meta name="twitter:description" content="{{ \Illuminate\Support\Str::limit(strip_tags($seoDesc), 200, '') }}">
    <meta name="twitter:image" content="{{ $seoImage }}">

    <link rel="icon" type="image/webp" href="{{ \App\Support\ResponsiveImage::url(IMG_FAVICON_PATH . ($allsettings['favicon'] ?? ''), 64) }}">
    <link rel="apple-touch-icon" href="{{ asset('frontend/amerce/images/logo/apple-touch-icon.png') }}">

    {{-- Polices (DM Sans, icônes) auto-hébergées et préchargées ; CSS en un seul fichier minifié : voir `npm run build:front` --}}
    <link rel="preload" href="{{ asset('frontend/amerce/fonts/dm-sans-latin.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="{{ asset('frontend/amerce/icon/icomoon/fonts/icomoon4dd5.woff?iw62j0') }}" as="font" type="font/woff" crossorigin>
    @stack('head_preload')
    <link rel="stylesheet" href="{{ $assetV('frontend/amerce/css/front.min.css') }}">
    @stack('head_css')

    @yield('json_ld')
    <script type="application/ld+json">
    {!! json_encode(array_filter([
        '@' . 'context' => 'https://schema.org',
        '@type' => ['Organization', 'LocalBusiness'],
        '@id' => url('/') . '#organization',
        'name' => $seoSite,
        'url' => url('/'),
        'logo' => asset(IMG_LOGO_PATH . ($allsettings['main_logo'] ?? '')),
        'image' => asset('frontend/amerce/images/og/adjia-og-1200x630.jpg'),
        'description' => \Illuminate\Support\Str::limit(strip_tags($allsettings['meta_description'] ?? ''), 300, ''),
        'telephone' => $allsettings['call_us'] ?? null,
        'email' => $allsettings['email'] ?? null,
        'address' => array_filter([
            '@type' => 'PostalAddress',
            'streetAddress' => $allsettings['address'] ?? null,
            'addressLocality' => $allsettings['state'] ?? null,
            'addressCountry' => 'BJ',
        ]),
        'areaServed' => ['@type' => 'Country', 'name' => 'Bénin'],
        'currenciesAccepted' => 'XOF',
        'contactPoint' => array_filter([
            '@type' => 'ContactPoint',
            'contactType' => 'customer service',
            'telephone' => $allsettings['call_us'] ?? null,
            'email' => $allsettings['email'] ?? null,
            'availableLanguage' => 'French',
        ]),
        'sameAs' => $sameAs ?: null,
    ]), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}
    </script>
</head>
