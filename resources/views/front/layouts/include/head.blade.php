@php
    $seoTitle = html_entity_decode(trim($__env->yieldContent('title')), ENT_QUOTES) ?: 'Accueil';
    $seoSite = $allsettings['app_title'] ?? config('app.name');
    $seoFullTitle = $seoTitle . ' | ' . $seoSite;
    $seoDesc = html_entity_decode(trim($__env->yieldContent('description')), ENT_QUOTES) ?: ($allsettings['meta_description'] ?? '');
    $seoImage = trim($__env->yieldContent('og_image')) ?: asset(IMG_LOGO_PATH . ($allsettings['main_logo'] ?? ''));
    $seoCanonical = trim($__env->yieldContent('canonical')) ?: url()->current();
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
    <meta name="theme-color" content="#2F3BA2">
    <link rel="canonical" href="{{ $seoCanonical }}">
    <link rel="alternate" href="{{ $seoCanonical }}" hreflang="fr-FR">

    {{-- Open Graph / Twitter dynamiques --}}
    <meta property="og:site_name" content="{{ $seoSite }}">
    <meta property="og:locale" content="fr_FR">
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:title" content="{{ $seoFullTitle }}">
    <meta property="og:description" content="{{ \Illuminate\Support\Str::limit(strip_tags($seoDesc), 200, '') }}">
    <meta property="og:url" content="{{ $seoCanonical }}">
    <meta property="og:image" content="{{ $seoImage }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $seoFullTitle }}">
    <meta name="twitter:description" content="{{ \Illuminate\Support\Str::limit(strip_tags($seoDesc), 200, '') }}">
    <meta name="twitter:image" content="{{ $seoImage }}">

    <link rel="shortcut icon" type="image/png" href="{{ asset(IMG_FAVICON_PATH . ($allsettings['favicon'] ?? '')) }}">
    <link rel="apple-touch-icon" href="{{ asset(IMG_FAVICON_PATH . ($allsettings['favicon'] ?? '')) }}">

    {{-- Design system Amerce --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="{{ asset('frontend/amerce/fonts/fonts.css') }}">
    <link rel="stylesheet" href="{{ asset('frontend/amerce/icon/icomoon/style.css') }}">
    <link rel="stylesheet" href="{{ asset('frontend/amerce/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('frontend/amerce/css/swiper-bundle.min.css') }}">
    <link rel="stylesheet" href="{{ asset('frontend/amerce/css/animate.css') }}">
    <link rel="stylesheet" href="{{ asset('frontend/amerce/css/styles.css') }}">
    <link rel="stylesheet" href="{{ asset('frontend/amerce/css/adjia.css') }}">
    @stack('head_css')

    @yield('json_ld')
    <script type="application/ld+json">
    {!! json_encode([
        '@context' => 'https://schema.org',
        '@type' => 'Organization',
        'name' => $seoSite,
        'url' => url('/'),
        'logo' => asset(IMG_LOGO_PATH . ($allsettings['main_logo'] ?? '')),
        'telephone' => $allsettings['call_us'] ?? null,
        'email' => $allsettings['email'] ?? null,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}
    </script>
</head>
