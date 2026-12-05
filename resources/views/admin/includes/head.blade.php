<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title') {{ '| ' . $allsettings['app_title'] }}</title>

    <link rel="shortcut icon" href="{{ asset(IMG_FAVICON_PATH . $allsettings['favicon']) }}" type="image/x-icon">
    <link rel="apple-touch-icon" href="{{ asset('frontend/amerce/images/logo/apple-touch-icon.png') }}">

    <link rel="stylesheet" href="{{ asset('admin/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('admin/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('admin/css/jquery.dataTables.min.css') }}">
    <link rel="stylesheet" href="{{ asset('backend/vendor/summernote/summernote-bs4.min.css') }}">
    <link rel="stylesheet" href="{{ asset('backend/vendor/select2/css/select2.min.css') }}">
    <link rel="stylesheet" href="{{ asset('backend/vendor/select2/css/select2-bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('admin/css/image-preview.css') }}">
    <link rel="stylesheet" href="{{ asset('admin/styles/main.css') }}">
    <link rel="stylesheet" href="{{ asset('admin/css/summernote.min.css') }}">
    <link rel="stylesheet" href="{{ asset('admin/css/summernote-lite.min.css') }}">
    <link rel="stylesheet" href="{{ asset('backend/css/admin/extra.css') }}">
    <link rel="stylesheet" href="{{ asset('frontend/assets/css/cookie-consent.css') }}">
    {{-- Design system ADJIA (Amerce) : chargé en dernier pour surcharger le thème historique --}}
    <link rel="stylesheet" href="{{ asset('frontend/amerce/fonts/fonts.css') }}">
    <link rel="stylesheet" href="{{ asset('backend/css/adjia-admin.css') . '?v=' . filemtime(public_path('backend/css/adjia-admin.css')) }}">
    @stack('post_styles')
</head>
