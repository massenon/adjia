@extends('front.layouts.master')
@section('title', $title ?? __('Mon panier'))
@section('description', $description ?? '')
@section('keywords', $keywords ?? '')
@section('robots', 'noindex,follow')
@section('content')
    @include('front.partials.page_title_shop', [
        'h1' => __('Mon panier'),
        'crumbs' => [[__('Mon panier'), null]],
    ])
    <section class="flat-spacing-2">
        <div class="container">
            <div class="empty-state">
                <span class="icon icon-Handbag" aria-hidden="true"></span>
                <h2 class="h4 mt-16">{{ __('Votre panier est vide') }}</h2>
                <p class="cl-text-2 mb-20">{{ __('Parcourez nos créations personnalisées pour trouver le produit idéal.') }}</p>
                <a href="{{ route('all.product') }}" class="tf-btn animate-btn">{{ __('Voir les produits') }}</a>
            </div>
        </div>
    </section>
@endsection
@push('head_css')
    <link rel="stylesheet" href="{{ asset('frontend/amerce/css/pages/shop-pages.css') }}">
@endpush
