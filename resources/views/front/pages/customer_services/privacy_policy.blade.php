@extends('front.layouts.master')
@section('title', seo_field('privacy-policy', 'title', __('Politique de confidentialité')))
@section('description', seo_field('privacy-policy', 'description', __('Comment Adjia Company collecte, utilise et protège vos données personnelles.')))
@section('keywords', $keywords ?? '')
@php $crumbs = [[__('Accueil'), route('front')], [__('Service client'), route('faq')], [__('Politique de confidentialité'), null]]; @endphp
@section('json_ld')
    @include('front.pages.partials.breadcrumb_ld', ['crumbs' => $crumbs])
@endsection
@push('head_css')
    <link rel="stylesheet" href="{{ asset('frontend/amerce/css/adjia-pages.css') }}">
@endpush
@section('content')
    @include('front.pages.partials.legal_page', ['h1' => __('Politique de confidentialité'), 'lead' => __('Comment Adjia Company collecte, utilise et protège vos données personnelles.'), 'location' => 'privacy_policy', 'crumbLabel' => __('Politique de confidentialité')])
@endsection
