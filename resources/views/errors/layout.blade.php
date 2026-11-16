{{-- Gabarit autonome des erreurs : n'utilise ni base de donnees, ni session, ni variables partagees. --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', __('Erreur')) | {{ config('app.name') }}</title>
    <meta name="robots" content="noindex,nofollow">
    <link rel="stylesheet" href="{{ asset('frontend/amerce/fonts/fonts.css') }}">
    <link rel="stylesheet" href="{{ asset('frontend/amerce/icon/icomoon/style.css') }}">
    <link rel="stylesheet" href="{{ asset('frontend/amerce/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('frontend/amerce/css/styles.css') }}">
    <link rel="stylesheet" href="{{ asset('frontend/amerce/css/adjia.css') }}">
    <link rel="stylesheet" href="{{ asset('frontend/amerce/css/adjia-pages.css') }}">
</head>
<body>
    <main id="main-content">
        <p class="text-center pt-4"><a href="{{ url('/') }}" class="h4 fw-bold link">{{ config('app.name') }}</a></p>
        @yield('content')
    </main>
</body>
</html>
