@extends('front.layouts.master')
@section('title', $title ?? __('Mes commandes'))
@section('description', $description ?? '')
@section('keywords', $keywords ?? '')
@section('robots', 'noindex,follow')
@section('content')
    @include('front.partials.page_title_shop', [
        'h1' => __('Mes commandes'),
        'crumbs' => [[__('Mon compte'), route('user.profile')], [__('Mes commandes'), null]],
        'lead' => __('Consultez et suivez toutes vos commandes.'),
    ])
    @php
        $tabs = [
            ['active', __('En cours'), $all_orders],
            ['delivered', __('Livrées'), $delivered_orders],
            ['cancelled', __('Annulées'), $canceled_orders],
        ];
    @endphp
    <section class="flat-spacing">
        <div class="container">
            <div class="row">
                <div class="col-lg-4 col-xl-3">
                    @include('front.layouts.include.user_profile_sidebar', ['menu' => 'order'])
                </div>
                <div class="col-lg-8 ms-auto">
                    <div class="my-account-content">
                        <ul class="nav-tab-list nav mb-24 d-flex flex-wrap gap-2" role="tablist">
                            @foreach ($tabs as $i => $t)
                                <li class="nav-tab-item" role="presentation">
                                    <button type="button" class="tf-btn-tab {{ $i === 0 ? 'active' : '' }}" id="tab-{{ $t[0] }}" data-bs-toggle="tab" data-bs-target="#pane-{{ $t[0] }}" role="tab" aria-controls="pane-{{ $t[0] }}" aria-selected="{{ $i === 0 ? 'true' : 'false' }}">
                                        <span class="h6 fw-medium">{{ $t[1] }} ({{ $t[2]->count() }})</span>
                                    </button>
                                </li>
                            @endforeach
                        </ul>
                        <div class="tab-content">
                            @foreach ($tabs as $i => $t)
                                <div class="tab-pane {{ $i === 0 ? 'active show' : '' }}" id="pane-{{ $t[0] }}" role="tabpanel" aria-labelledby="tab-{{ $t[0] }}" tabindex="0">
                                    <div class="my-order_list d-grid gap-24">
                                        @forelse ($t[2] as $o)
                                            <article class="wg-my-order">
                                                <div class="order-heading">
                                                    <div class="order_number fw-medium">{{ __('Commande n°') }}
                                                        <span class="number-code fw-semibold">{{ $o->Order_Number }}</span>
                                                        <span class="cl-text-3 text-caption-01">· {{ \Carbon\Carbon::parse($o->created_at)->translatedFormat('j F Y') }}</span>
                                                    </div>
                                                    <div class="order_status fw-medium">{{ __('Statut') }} :
                                                        @include('front.partials.order_status', ['status' => $o->Order_Status])
                                                    </div>
                                                </div>
                                                <div class="order-content">
                                                    @foreach ($o->order_details as $d)
                                                        @if ($d->product)
                                                            @php $dname = langConverter($d->product->en_Product_Name, $d->product->fr_Product_Name); @endphp
                                                            <div class="order_prd_item">
                                                                <div class="prd__image">
                                                                    <img loading="lazy" width="100" height="100" src="{{ asset(ProductImage() . $d->product->Primary_Image) }}" alt="{{ $dname }}" title="{{ $dname }}">
                                                                </div>
                                                                <div class="prd__info"><p class="name fw-medium">{{ $dname }}</p></div>
                                                                <div class="prd__price fw-medium"><span class="quantity">{{ $d->Quantity }}</span> × <span class="price">{{ currencyConverter($d->Price) }}</span></div>
                                                            </div>
                                                        @endif
                                                    @endforeach
                                                    <p class="fw-semibold mt-12">{{ __('Total') }} : <span class="text-primary">{{ currencyConverter($o->Grand_Total) }}</span></p>
                                                    <div class="group-btn">
                                                        <a href="{{ route('user.profile.track.my.order', encrypt($o->id)) }}" class="action-order tf-btn small animate-btn">{{ $t[0] === 'delivered' ? __('Voir et donner mon avis') : __('Suivre la commande') }}</a>
                                                    </div>
                                                </div>
                                            </article>
                                        @empty
                                            <p class="cl-text-2">{{ __('Aucune commande dans cette catégorie.') }}</p>
                                        @endforelse
                                    </div>
                                </div>
                            @endforeach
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
