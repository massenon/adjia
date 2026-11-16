@extends('front.layouts.master')
@section('title', $title ?? __('Nouveau mot de passe'))
@section('description', $description ?? '')
@section('keywords', $keywords ?? '')
@section('robots', 'noindex,follow')
@section('content')
    @include('front.partials.page_title_shop', [
        'h1' => __('Nouveau mot de passe'),
        'crumbs' => [[__('Connexion'), route('login')], [__('Nouveau mot de passe'), null]],
    ])
    <section class="section-log flat-spacing">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-md-8 col-lg-5">
                    <div class="col-left">
                        <h2 class="title h4 mb-20">{{ __('Choisissez un nouveau mot de passe') }}</h2>
                        <form action="{{ route('reset.password.post') }}" method="post" class="form-log" novalidate>
                            @csrf
                            <input type="hidden" name="token" value="{{ $token }}">
                            <div class="form-content">
                                <fieldset class="tf-field">
                                    <label for="reset-email" class="tf-lable fw-medium">{{ __('Adresse e-mail') }} <span class="text-primary">*</span></label>
                                    <input type="email" id="reset-email" name="email" value="{{ old('email') }}" autocomplete="email" required aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}" @error('email') aria-describedby="err-email" @enderror>
                                    @include('front.partials.field_error', ['name' => 'email'])
                                </fieldset>
                                <fieldset class="tf-field password-wrapper">
                                    <label for="reset-pass" class="tf-lable fw-medium">{{ __('Nouveau mot de passe') }} <span class="text-primary">*</span></label>
                                    <div class="password-wrapper w-100">
                                        <span class="toggle-pass icon-EyeSlash fs-20 cl-text-3" role="button" tabindex="0" aria-label="{{ __('Afficher le mot de passe') }}"></span>
                                        <input class="password-field" type="password" id="reset-pass" name="password" autocomplete="new-password" required aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}" @error('password') aria-describedby="err-password" @enderror>
                                    </div>
                                    @include('front.partials.field_error', ['name' => 'password'])
                                </fieldset>
                                <fieldset class="tf-field password-wrapper">
                                    <label for="reset-pass2" class="tf-lable fw-medium">{{ __('Confirmer le mot de passe') }} <span class="text-primary">*</span></label>
                                    <div class="password-wrapper w-100">
                                        <span class="toggle-pass icon-EyeSlash fs-20 cl-text-3" role="button" tabindex="0" aria-label="{{ __('Afficher le mot de passe') }}"></span>
                                        <input class="password-field" type="password" id="reset-pass2" name="password_confirmation" autocomplete="new-password" required aria-invalid="{{ $errors->has('password_confirmation') ? 'true' : 'false' }}" @error('password_confirmation') aria-describedby="err-password_confirmation" @enderror>
                                    </div>
                                    @include('front.partials.field_error', ['name' => 'password_confirmation'])
                                </fieldset>
                            </div>
                            <button type="submit" class="tf-btn animate-btn w-100">{{ __('Enregistrer le mot de passe') }}</button>
                        </form>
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
