<head>
    <meta charset="UTF-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>@yield('title') {{ __('| ' . $allsettings['app_title']) }}</title>
    <meta name="description" content="@yield('description')" />
    <meta name="keywords" content="@yield('keywords')" />
    <meta name="author" content="{{ $allsettings['meta_author'] }}" />
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <!-- fonts file -->
    <link href="https://fonts.googleapis.com/css2?family=Jost:wght@300;400;500;600;700;800;900&display=swap"
        rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Allison&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Marcellus&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Lato:wght@300;400;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Fira+Sans:wght@300;400;500;600;700&display=swap"
        rel="stylesheet">

    <!-- css file  -->
    <link rel="stylesheet" href="{{ asset('frontend/assets/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('frontend/assets/css/plugins.css') }}">
    <link rel="stylesheet" href="{{ asset('frontend/assets/css/owl.carousel.min.css') }}">
    <link rel="stylesheet" href="{{ asset('frontend/assets/css/owl.theme.default.min.css') }}">
    <link rel="stylesheet" href="{{ asset('frontend/assets/css/style.min.css') }}">
    <link rel="stylesheet" href="{{ asset('frontend/assets/css/extra.css') }}">
    <link rel="stylesheet" href="{{ asset('frontend/assets/css/responsive.css') }}">
    <link rel="stylesheet" href="{{ asset('frontend/assets/css/cookie-consent.css') }}">


    <meta property="og:image:width" content="240"/>
    <meta property="og:image:height" content="90"/>
    <meta property="og:type" content="website"/>
    <meta property="og:title" content="{{ __('| ' . $allsettings['app_title']) }}"/>
    <meta property="og:description" content="@yield('description')"/>
    <meta property="og:url" content="https://adjiacompany.com/"/>
    <meta property="fb:app_id" content=""/>
    <meta name="twitter:card" content="summary_large_image"/>
    <meta name="twitter:site" content="@{{ __('| ' . $allsettings['app_title']) }}"/>
    <meta name="twitter:title" content="{{ __('| ' . $allsettings['app_title']) }}"/>
    <meta name="twitter:description" content="@yield('description')"/>
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black">
    <meta name="apple-mobile-web-app-title" content="{{ __('| ' . $allsettings['app_title']) }}">
    <meta name="msapplication-TileImage" content="{{ asset(IMG_FAVICON_PATH . $allsettings['favicon']) }}">
    <meta name="msapplication-TileColor" content="#2F3BA2">
    <link rel="manifest" href="https://adjiacompany.com/manifest.json">
    <link rel="apple-touch-icon" href="{{ asset(IMG_FAVICON_PATH . $allsettings['favicon']) }}">
    <link rel="shortcut icon" type="image/png" href="{{ asset(IMG_FAVICON_PATH . $allsettings['favicon']) }}"/>
    <link rel="canonical" href="https://adjiacompany.com/"/>
    <link rel="alternate" href="https://adjiacompany.com/" hreflang="fr-FR"/>

    <!-- Favicon -->
    <link rel="shortcut icon" href="{{ asset(IMG_FAVICON_PATH . $allsettings['favicon']) }}" type="image/x-icon">
    {{-- toastr --}}
<link rel="stylesheet" href="{{ asset('admin/css/toastr.min.css') }}">

</head>
