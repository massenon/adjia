@extends('front.layouts.master')
@section('title', $title ?? __('Aucun produit'))
@section('description', $description ?? __('Aucun produit disponible pour le moment.'))
@section('keywords', $keywords ?? '')
@section('robots', 'noindex,follow')
@section('content')
    <section class="section-page-title text-center flat-spacing-2 pb-0">
        <div class="container">
            <div class="main-page-title">
                <nav class="breadcrumbs" aria-label="{{ __('Fil d\'Ariane') }}">
                    <a href="{{ route('front') }}" class="text-caption-01 cl-text-3 link" title="{{ __('Accueil') }}">{{ __('Accueil') }}</a>
                    <i class="icon icon-CaretRightThin cl-text-3" aria-hidden="true"></i>
                    <span class="text-caption-01" aria-current="page">{{ __('Aucun produit') }}</span>
                </nav>
                <h1 class="h3">{{ isset($search) ? __('Aucun résultat pour') . ' « ' . $search . ' »' : __('Aucun produit trouvé') }}</h1>
                <p class="text-body-1 cl-text-2">{{ __('Essayez un autre mot-clé ou parcourez toute notre boutique.') }}</p>
            </div>
        </div>
    </section>
    <section class="flat-spacing">
        <div class="container text-center">
            <a href="{{ route('all.product') }}" class="tf-btn animate-btn" title="{{ __('Voir tous les produits') }}">{{ __('Voir tous les produits') }}</a>
            <a href="{{ route('front') }}" class="tf-btn btn-white" title="{{ __('Retour à l\'accueil') }}">{{ __('Retour à l\'accueil') }}</a>
        </div>
    </section>
@endsection
