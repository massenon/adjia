@extends('front.layouts.master')
@section('title', $title ?? __('Suivi de commande'))
@section('description', $description ?? '')
@section('keywords', $keywords ?? '')
@section('robots', 'noindex,follow')
@section('content')
    @include('front.partials.page_title_shop', [
        'h1' => __('Suivi de commande'),
        'crumbs' => [[__('Suivi de commande'), null]],
        'lead' => __('Commande n°') . ' ' . $order->Order_Number,
    ])
    <section class="flat-spacing-2">
        <div class="container">
            @include('front.partials.order_progress', ['order' => $order])
            @include('front.partials.order_lines', ['order' => $order, 'withReview' => false])
            <div class="mt-20">
                <a href="{{ route('all.product') }}" class="tf-btn btn-stroke">{{ __('Continuer mes achats') }}</a>
            </div>
        </div>
    </section>
@endsection
@push('head_css')
    <link rel="stylesheet" href="{{ asset('frontend/amerce/css/pages/shop-pages.css') }}">
@endpush
