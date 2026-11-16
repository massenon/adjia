@extends('front.layouts.master')
@section('title', $title ?? __('Mon compte'))
@section('description', $description ?? '')
@section('keywords', $keywords ?? '')
@section('robots', 'noindex,follow')
@section('content')
    @include('front.partials.page_title_shop', [
        'h1' => __('Mon compte'),
        'crumbs' => [[__('Mon compte'), null]],
        'lead' => __('Gérez votre profil, suivez vos commandes et mettez à jour vos informations.'),
    ])
    <section class="flat-spacing">
        <div class="container">
            <div class="row">
                <div class="col-lg-4 col-xl-3">
                    @include('front.layouts.include.user_profile_sidebar', ['menu' => 'profile'])
                </div>
                <div class="col-lg-8 ms-auto">
                    <div class="my-account-content">
                        <h2 class="account-title h4">{{ __('Bonjour') }} {{ $user->name }}</h2>

                        <div class="account-stat-grid">
                            <div class="order-box">
                                <div class="order_info">
                                    <p class="info__label cl-text-2">{{ __('Commandes en cours') }}</p>
                                    <p class="info__count h5 type-semibold">{{ $orders_active }}</p>
                                </div>
                                <div class="order_icon"><i class="icon icon-HourglassMedium" aria-hidden="true"></i></div>
                            </div>
                            <div class="order-box">
                                <div class="order_info">
                                    <p class="info__label cl-text-2">{{ __('Commandes annulées') }}</p>
                                    <p class="info__count h5 type-semibold">{{ $orders_cancelled }}</p>
                                </div>
                                <div class="order_icon"><i class="icon icon-ReceiptX" aria-hidden="true"></i></div>
                            </div>
                            <div class="order-box">
                                <div class="order_info">
                                    <p class="info__label cl-text-2">{{ __('Total des commandes') }}</p>
                                    <p class="info__count h5 type-semibold">{{ $orders_total }}</p>
                                </div>
                                <div class="order_icon"><i class="icon icon-Package" aria-hidden="true"></i></div>
                            </div>
                        </div>

                        <div class="account-my_recent">
                            <h3 class="title-case h6">{{ __('Commandes récentes') }}</h3>
                            @if ($recent_orders->isEmpty())
                                <p class="cl-text-2">{{ __('Vous n’avez pas encore passé de commande.') }}
                                    <a href="{{ route('all.product') }}" class="link text-decoration-underline">{{ __('Découvrir nos produits') }}</a></p>
                            @else
                                <div class="overflow-auto">
                                    <table class="table-my_recent">
                                        <caption class="visually-hidden">{{ __('Commandes récentes') }}</caption>
                                        <thead>
                                            <tr>
                                                <th scope="col">{{ __('Commande') }}</th>
                                                <th scope="col">{{ __('Produits') }}</th>
                                                <th scope="col">{{ __('Total') }}</th>
                                                <th scope="col">{{ __('Statut') }}</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($recent_orders as $o)
                                                @php $first = optional($o->order_details->first())->product; @endphp
                                                <tr class="tb-order-item">
                                                    <td class="tb-order_code fw-medium">
                                                        <a href="{{ route('user.profile.track.my.order', encrypt($o->id)) }}" class="link">{{ $o->Order_Number }}</a>
                                                    </td>
                                                    <td>
                                                        @if ($first)
                                                            @php $fname = langConverter($first->en_Product_Name, $first->fr_Product_Name); @endphp
                                                            <div class="tb-order_product">
                                                                <a href="{{ route('single.product', $first->en_Product_Slug) }}" class="img-prd" title="{{ $fname }}">
                                                                    <img loading="lazy" width="48" height="48" src="{{ asset(ProductImage() . $first->Primary_Image) }}" alt="{{ $fname }}" title="{{ $fname }}">
                                                                </a>
                                                                <div class="infor-prd">
                                                                    <span class="prd_name fw-medium lh-24">{{ $fname }}</span>
                                                                    @if ($o->order_details->count() > 1)
                                                                        <p class="prd_type cl-text-2 text-caption-01">+ {{ $o->order_details->count() - 1 }} {{ __('autre(s) article(s)') }}</p>
                                                                    @endif
                                                                </div>
                                                            </div>
                                                        @endif
                                                    </td>
                                                    <td class="tb-order_price fw-medium">{{ currencyConverter($o->Grand_Total) }}</td>
                                                    <td>@include('front.partials.order_status', ['status' => $o->Order_Status])</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endif
                        </div>

                        <div class="row mt-32 gy-3">
                            <div class="col-md-6">
                                <div class="p-4 border rounded h-100">
                                    <h3 class="h6 mb-12">{{ __('Informations personnelles') }}</h3>
                                    <ul class="cl-text-2 lh-28">
                                        <li>{{ __('Nom') }} : {{ $user->name }}</li>
                                        <li>{{ __('Date de naissance') }} : {{ $user->DOB ?: __('Non renseignée') }}</li>
                                        <li>{{ __('Genre') }} : {{ $user->Gender === 'Male' ? __('Homme') : ($user->Gender === 'Female' ? __('Femme') : __('Non renseigné')) }}</li>
                                        <li>{{ __('Téléphone') }} : {{ $user->Number ?: __('Non renseigné') }}</li>
                                    </ul>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="p-4 border rounded h-100">
                                    <h3 class="h6 mb-12">{{ __('Coordonnées') }}</h3>
                                    <ul class="cl-text-2 lh-28">
                                        <li>{{ $user->email }}</li>
                                        <li>{{ $user->street_address ?: __('Adresse non renseignée') }}</li>
                                    </ul>
                                    <a href="{{ route('user.profile.edit') }}" class="tf-btn btn-stroke small mt-12">{{ __('Modifier mon profil') }}</a>
                                </div>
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
