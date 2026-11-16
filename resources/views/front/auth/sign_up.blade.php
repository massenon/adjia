@extends('front.layouts.master')
@section('title', $title ?? __('Créer un compte'))
@section('description', $description ?? '')
@section('keywords', $keywords ?? '')
@section('robots', 'noindex,follow')
@section('content')
    @include('front.partials.page_title_shop', [
        'h1' => __('Créer un compte'),
        'crumbs' => [[__('Connexion'), route('login')], [__('Créer un compte'), null]],
        'lead' => __('Rejoignez Adjia Company pour commander et suivre vos créations personnalisées.'),
    ])
    <section class="section-log flat-spacing">
        <div class="container">
            <div class="row align-items-start gy-30">
                <div class="col-md-6 col-lg-5 ms-auto">
                    <div class="col-left">
                        <h2 class="title h4 mb-20">{{ __('Vos informations') }}</h2>
                        <form action="{{ route('user.sign.up.post') }}" method="post" class="form-log" novalidate>
                            @csrf
                            <div class="form-content">
                                <fieldset class="tf-field">
                                    <label for="reg-name" class="tf-lable fw-medium">{{ __('Nom complet') }} <span class="text-primary">*</span></label>
                                    <input type="text" id="reg-name" name="name" value="{{ old('name') }}" autocomplete="name" required aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}" @error('name') aria-describedby="err-name" @enderror>
                                    @include('front.partials.field_error', ['name' => 'name'])
                                </fieldset>
                                <fieldset class="tf-field">
                                    <label for="reg-email" class="tf-lable fw-medium">{{ __('Adresse e-mail') }} <span class="text-primary">*</span></label>
                                    <input type="email" id="reg-email" name="email" value="{{ old('email') }}" autocomplete="email" required aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}" @error('email') aria-describedby="err-email" @enderror>
                                    @include('front.partials.field_error', ['name' => 'email'])
                                </fieldset>
                                <fieldset class="tf-field password-wrapper">
                                    <label for="reg-pass" class="tf-lable fw-medium">{{ __('Mot de passe') }} <span class="text-primary">*</span></label>
                                    <div class="password-wrapper w-100">
                                        <span class="toggle-pass icon-EyeSlash fs-20 cl-text-3" role="button" tabindex="0" aria-label="{{ __('Afficher le mot de passe') }}"></span>
                                        <input class="password-field" type="password" id="reg-pass" name="password" autocomplete="new-password" required aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}" aria-describedby="reg-pass-help @error('password') err-password @enderror">
                                    </div>
                                    <p class="text-caption-01 cl-text-3 mt-4" id="reg-pass-help">{{ __('Entre 5 et 12 caractères.') }}</p>
                                    @include('front.partials.field_error', ['name' => 'password'])
                                </fieldset>
                                <fieldset class="tf-field password-wrapper">
                                    <label for="reg-pass2" class="tf-lable fw-medium">{{ __('Confirmer le mot de passe') }} <span class="text-primary">*</span></label>
                                    <div class="password-wrapper w-100">
                                        <span class="toggle-pass icon-EyeSlash fs-20 cl-text-3" role="button" tabindex="0" aria-label="{{ __('Afficher le mot de passe') }}"></span>
                                        <input class="password-field" type="password" id="reg-pass2" name="confirm_password" autocomplete="new-password" required aria-invalid="{{ $errors->has('confirm_password') ? 'true' : 'false' }}" @error('confirm_password') aria-describedby="err-confirm_password" @enderror>
                                    </div>
                                    @include('front.partials.field_error', ['name' => 'confirm_password'])
                                </fieldset>
                            </div>
                            <button type="submit" class="tf-btn animate-btn w-100">{{ __('Créer mon compte') }}</button>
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
                        <h2 class="h4 mb-8">{{ __('Vous avez déjà un compte ?') }}</h2>
                        <p class="cl-text-2 mb-20">{{ __('Connectez-vous pour retrouver vos commandes et vos favoris.') }}</p>
                        <a href="{{ route('login') }}" class="tf-btn animate-btn">{{ __('Se connecter') }}</a>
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
