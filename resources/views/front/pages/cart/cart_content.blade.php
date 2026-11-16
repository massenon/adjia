@extends('front.layouts.master')
@section('title', $title ?? __('Mon panier'))
@section('description', $description ?? '')
@section('keywords', $keywords ?? '')
@section('robots', 'noindex,follow')
@section('content')
    @include('front.partials.page_title_shop', [
        'h1' => __('Mon panier'),
        'crumbs' => [[__('Mon panier'), null]],
        'lead' => __('Vérifiez vos articles, ajustez les quantités puis passez à la commande.'),
    ])

    @php
        $subtotalValue = (float) str_replace(',', '', subtotal());
        $couponValue = (float) Session::get('CouponAmount', 0);
        $grandValue = max($subtotalValue - $couponValue, 0);
        $whatsapp = app(\App\Http\Services\WhatsappOrderService::class);
        $waLink = $whatsapp->isConfigured() ? $whatsapp->cartLink($content) : null;
    @endphp

    <section class="section-shoping-cart each-list-prd flat-spacing-2">
        <div class="container">
            <div class="row">
                <div class="col-lg-8">
                    <div class="overflow-auto">
                        <table class="tf-table-page-cart">
                            <caption class="visually-hidden">{{ __('Articles de votre panier') }}</caption>
                            <thead>
                                <tr>
                                    <th scope="col"><span class="h6 fw-medium">{{ __('Produits') }}</span></th>
                                    <th scope="col"><span class="h6 fw-medium">{{ __('Prix') }}</span></th>
                                    <th scope="col"><span class="h6 fw-medium">{{ __('Quantité') }}</span></th>
                                    <th scope="col" class="text-end"><span class="h6 fw-medium">{{ __('Total') }}</span></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($content as $item)
                                    @include('front.pages.cart.cart_item', ['item' => $item])
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <form class="ip-discount-code" action="{{ route('apply.coupon') }}" method="post">
                        @csrf
                        <label for="coupon_code" class="visually-hidden">{{ __('Code promo') }}</label>
                        <input type="text" id="coupon_code" name="coupon_code" placeholder="{{ __('Ajouter un code promo') }}" value="{{ Session::get('couponCode') }}" required>
                        <button class="tf-btn animate-btn" type="submit">{{ __('Appliquer le code') }}</button>
                    </form>
                </div>

                <div class="col-lg-4">
                    <div class="fl-sidebar-cart mt-lg-0 sticky-top">
                        <div class="box-order-summary">
                            <h2 class="title h5 mb-20">{{ __('Récapitulatif') }}</h2>
                            <div class="subtotal d-flex justify-content-between align-items-center">
                                <p class="fw-medium lh-24">{{ __('Sous-total') }}</p>
                                <span class="total fw-medium lh-24">{{ currencyConverter($subtotalValue) }}</span>
                            </div>
                            @if ($couponValue > 0)
                                <div class="discount d-flex justify-content-between align-items-center">
                                    <p class="fw-medium lh-24">{{ __('Réduction') }}</p>
                                    <span class="total fw-medium lh-24">-{{ currencyConverter($couponValue) }}</span>
                                </div>
                            @endif
                            <p class="text-caption-01 cl-text-3 mt-12">{{ __('Taxes et frais de livraison calculés à la validation de la commande.') }}</p>
                            <p class="total-order d-flex justify-content-between align-items-center h5">
                                <span>{{ __('Total') }}</span>
                                <span class="total each-total-price">{{ currencyConverter($grandValue) }}</span>
                            </p>
                            <div class="d-grid gap-2">
                                <a href="{{ route('checkout') }}" class="tf-btn animate-btn w-100">{{ __('Passer la commande') }}</a>
                                @if ($waLink)
                                    <a href="{{ $waLink }}" target="_blank" rel="noopener" class="tf-btn btn-whatsapp w-100"><i class="icon-whatsapp-brand" aria-hidden="true"></i>{{ __('Commander via WhatsApp') }}</a>
                                @endif
                                <a href="{{ route('all.product') }}" class="tf-btn btn-stroke w-100">{{ __('Continuer mes achats') }}</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
@push('head_css')
    <link rel="stylesheet" href="{{ asset('frontend/amerce/css/pages/shop-pages.css') }}">
@endpush
@push('post_script')
    <script>document.body.classList.add('page-cart');</script>
@endpush
