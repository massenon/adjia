@extends('front.layouts.master')
@section('title', $title)
@section('description', $description)
@section('keywords', $keywords)
@section('robots', 'noindex,nofollow')
@section('content')
    <section class="flat-spacing-2">
        <div class="container">
            <div class="empty-state">
                @if ($done)
                    <span class="icon icon-CheckCircle" aria-hidden="true"></span>
                    <h1 class="h3 mt-16">{{ __('Vous êtes désinscrit') }}</h1>
                    <p class="cl-text-2 mb-20">{{ __('Nous ne vous enverrons plus de rappels de panier, de demandes d’avis ni de newsletter. Vous continuerez à recevoir les e-mails liés à vos commandes.') }}</p>
                    <a href="{{ route('front') }}" class="tf-btn animate-btn">{{ __('Retour à la boutique') }}</a>
                @else
                    <h1 class="h3 mt-16">{{ __('Se désinscrire de nos messages') }}</h1>
                    <p class="cl-text-2 mb-20">{{ __('Confirmez pour ne plus recevoir de rappels de panier, de demandes d’avis ni de newsletter. Les e-mails liés à vos commandes restent actifs.') }}</p>
                    <form method="post" action="{{ $action }}">
                        @csrf
                        <button type="submit" class="tf-btn animate-btn">{{ __('Confirmer la désinscription') }}</button>
                    </form>
                @endif
            </div>
        </div>
    </section>
@endsection
@push('head_css')
    <link rel="stylesheet" href="{{ asset('frontend/amerce/css/pages/shop-pages.css') }}">
@endpush
