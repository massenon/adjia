@extends('front.layouts.master')
@section('title', seo_field('shipping-return', 'title', __('Livraison et retours')))
@section('description', seo_field('shipping-return', 'description', __('Délais, modes de livraison et conditions de retour de vos commandes.')))
@section('keywords', $keywords ?? '')
@php $crumbs = [[__('Accueil'), route('front')], [__('Service client'), route('faq')], [__('Livraison & retours'), null]]; @endphp
@section('json_ld')
    @include('front.pages.partials.breadcrumb_ld', ['crumbs' => $crumbs])
@endsection
@push('head_css')
    <link rel="stylesheet" href="{{ asset('frontend/amerce/css/adjia-pages.css') }}">
@endpush
@section('content')
    @include('front.pages.partials.legal_page', ['h1' => __('Livraison et retours'), 'lead' => __('Délais, modes de livraison et conditions de retour de vos commandes.'), 'location' => 'shipping_return', 'crumbLabel' => __('Livraison & retours')])
@endsection
