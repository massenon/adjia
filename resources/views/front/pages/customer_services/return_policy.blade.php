@extends('front.layouts.master')
@section('title', seo_field('refund-policy', 'title', __('Politique de remboursement')))
@section('description', seo_field('refund-policy', 'description', __('Dans quels cas et comment obtenir un remboursement ou un échange.')))
@section('keywords', $keywords ?? '')
@php $crumbs = [[__('Accueil'), route('front')], [__('Service client'), route('faq')], [__('Remboursement'), null]]; @endphp
@section('json_ld')
    @include('front.pages.partials.breadcrumb_ld', ['crumbs' => $crumbs])
@endsection
@push('head_css')
    <link rel="stylesheet" href="{{ asset('frontend/amerce/css/adjia-pages.css') }}">
@endpush
@section('content')
    @include('front.pages.partials.legal_page', ['h1' => __('Politique de remboursement'), 'lead' => __('Dans quels cas et comment obtenir un remboursement ou un échange.'), 'location' => 'return_policy', 'crumbLabel' => __('Remboursement')])
@endsection
