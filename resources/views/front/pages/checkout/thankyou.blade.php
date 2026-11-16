@extends('front.layouts.master')
@section('title', $title ?? __('Commande confirmée'))
@section('description', $description ?? '')
@section('keywords', $keywords ?? '')
@section('robots', 'noindex,follow')
@section('content')
    <section class="flat-spacing-2">
        <div class="container">
            <div class="empty-state">
                <span class="icon icon-CheckCircle" aria-hidden="true"></span>
                <h1 class="h3 mt-16">{{ __('Merci pour votre commande !') }}</h1>
                <p class="cl-text-2 mb-20">{{ __('Votre commande a bien été enregistrée et sera traitée dans les meilleurs délais. Vous allez recevoir un e-mail de confirmation.') }}</p>
                <div class="d-flex gap-3 justify-content-center flex-wrap">
                    <a href="{{ route('all.product') }}" class="tf-btn animate-btn">{{ __('Continuer mes achats') }}</a>
                    @auth
                        <a href="{{ route('user.profile.myOrder') }}" class="tf-btn btn-stroke">{{ __('Voir mes commandes') }}</a>
                    @endauth
                </div>
            </div>
        </div>
    </section>
@endsection
@push('head_css')
    <link rel="stylesheet" href="{{ asset('frontend/amerce/css/pages/shop-pages.css') }}">
@endpush
