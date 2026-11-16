@extends('front.layouts.master')
@section('title', $title ?? __('Connexion'))
@section('description', $description ?? '')
@section('keywords', $keywords ?? '')
@section('robots', 'noindex,follow')
@section('content')
    @include('front.partials.page_title_shop', [
        'h1' => __('Connexion'),
        'crumbs' => [[__('Connexion'), null]],
        'lead' => __('Connectez-vous pour suivre vos commandes et retrouver vos favoris.'),
    ])
    <section class="section-log flat-spacing">
        <div class="container">
            <div class="row align-items-start gy-30">
                <div class="col-md-6 col-lg-5 ms-auto">
                    <div class="col-left">
                        <h2 class="title h4 mb-20">{{ __('Déjà client ?') }}</h2>
                        <form action="{{ route('user.sign.in.post') }}" method="post" class="form-log" novalidate>
                            @csrf
                            <div class="form-content">
                                <fieldset class="tf-field">
                                    <label for="login-email" class="tf-lable fw-medium">{{ __('Adresse e-mail') }} <span class="text-primary">*</span></label>
                                    <input type="email" id="login-email" name="email" value="{{ old('email') }}" autocomplete="email" required aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}" @error('email') aria-describedby="err-email" @enderror>
                                    @include('front.partials.field_error', ['name' => 'email'])
                                </fieldset>
                                <fieldset class="tf-field password-wrapper">
                                    <label for="login-pass" class="tf-lable fw-medium">{{ __('Mot de passe') }} <span class="text-primary">*</span></label>
                                    <div class="password-wrapper w-100">
                                        <span class="toggle-pass icon-EyeSlash fs-20 cl-text-3" role="button" tabindex="0" aria-label="{{ __('Afficher le mot de passe') }}"></span>
                                        <input class="password-field" type="password" id="login-pass" name="password" autocomplete="current-password" required aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}" @error('password') aria-describedby="err-password" @enderror>
                                    </div>
                                    @include('front.partials.field_error', ['name' => 'password'])
                                </fieldset>
                                <fieldset class="field-bottom">
                                    <div class="checkbox-wrap">
                                        <input class="tf-check style-2" type="checkbox" id="remember" name="remember" value="1">
                                        <label for="remember">{{ __('Se souvenir de moi') }}</label>
                                    </div>
                                    <a href="{{ route('forget.password.get') }}" class="link text-decoration-underline"><span class="text-caption-01 fw-semibold">{{ __('Mot de passe oublié ?') }}</span></a>
                                </fieldset>
                            </div>
                            <button type="submit" class="tf-btn animate-btn w-100">{{ __('Se connecter') }}</button>
                        </form>
                        <p class="auth-sep">{{ __('ou continuer avec') }}</p>
                        <div class="auth-social">
                            <a href="{{ route('user.redirect_google') }}" class="tf-btn btn-stroke w-100" rel="nofollow">{{ __('Continuer avec Google') }}</a>
                            <a href="{{ route('user.redirect_facebook') }}" class="tf-btn btn-stroke w-100" rel="nofollow">{{ __('Continuer avec Facebook') }}</a>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 col-lg-5 me-auto">
                    <div class="col-right">
                        <h2 class="h4 mb-8">{{ __('Nouveau client') }}</h2>
                        <p class="cl-text-2 mb-20">{{ __('Créez un compte pour suivre vos commandes, enregistrer vos favoris et commander plus vite.') }}</p>
                        <a href="{{ route('user.sign.up') }}" class="tf-btn animate-btn">{{ __('Créer un compte') }}</a>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
@push('head_css')
    <link rel="stylesheet" href="{{ asset('frontend/amerce/css/pages/shop-pages.css') }}">
@endpush
@push('post_script')
    <script src="{{ asset('frontend/amerce/js/pages/auth.js') }}"></script>
@endpush
