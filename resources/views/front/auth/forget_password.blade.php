@extends('front.layouts.master')
@section('title', $title ?? __('Mot de passe oublié'))
@section('description', $description ?? '')
@section('keywords', $keywords ?? '')
@section('robots', 'noindex,follow')
@section('content')
    @include('front.partials.page_title_shop', [
        'h1' => __('Mot de passe oublié'),
        'crumbs' => [[__('Connexion'), route('login')], [__('Mot de passe oublié'), null]],
    ])
    <section class="section-log flat-spacing">
        <div class="container">
            <div class="row align-items-start gy-30">
                <div class="col-md-6 col-lg-5 ms-auto">
                    <div class="col-left">
                        <h2 class="title h4 mb-10">{{ __('Réinitialiser votre mot de passe') }}</h2>
                        <p class="cl-text-2 mb-20">{{ __('Nous vous enverrons un lien pour choisir un nouveau mot de passe.') }}</p>
                        <form action="{{ route('forget.password.post') }}" method="post" class="form-log" novalidate>
                            @csrf
                            <div class="form-content">
                                <fieldset class="tf-field">
                                    <label for="forgot-email" class="tf-lable fw-medium">{{ __('Adresse e-mail') }} <span class="text-primary">*</span></label>
                                    <input type="email" id="forgot-email" name="email" value="{{ old('email') }}" autocomplete="email" required aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}" @error('email') aria-describedby="err-email" @enderror>
                                    @include('front.partials.field_error', ['name' => 'email'])
                                </fieldset>
                            </div>
                            <button type="submit" class="tf-btn animate-btn">{{ __('Envoyer le lien') }}</button>
                        </form>
                    </div>
                </div>
                <div class="col-md-6 col-lg-5 me-auto">
                    <div class="col-right">
                        <h2 class="h4 mb-8">{{ __('Vous avez retrouvé votre mot de passe ?') }}</h2>
                        <p class="cl-text-2 mb-20">{{ __('Reconnectez-vous pour accéder à votre compte.') }}</p>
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
