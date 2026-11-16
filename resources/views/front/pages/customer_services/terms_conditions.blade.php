@extends('front.layouts.master')
@section('title', seo_field('terms-conditions', 'title', __('Conditions générales de vente')))
@section('description', seo_field('terms-conditions', 'description', __('Les règles qui encadrent vos commandes d’impression, de découpe et de personnalisation.')))
@section('keywords', $keywords ?? '')
@php $crumbs = [[__('Accueil'), route('front')], [__('Service client'), route('faq')], [__('Conditions générales'), null]]; @endphp
@section('json_ld')
    @include('front.pages.partials.breadcrumb_ld', ['crumbs' => $crumbs])
@endsection
@push('head_css')
    <link rel="stylesheet" href="{{ asset('frontend/amerce/css/adjia-pages.css') }}">
@endpush
@section('content')
    @include('front.pages.partials.legal_page', ['h1' => __('Conditions générales de vente'), 'lead' => __('Les règles qui encadrent vos commandes d’impression, de découpe et de personnalisation.'), 'location' => 'terms_conditions', 'crumbLabel' => __('Conditions générales')])
@endsection
