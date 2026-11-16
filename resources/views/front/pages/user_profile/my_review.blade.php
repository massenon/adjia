@extends('front.layouts.master')
@section('title', $title ?? __('Mes avis'))
@section('description', $description ?? '')
@section('keywords', $keywords ?? '')
@section('robots', 'noindex,follow')
@section('content')
    @include('front.partials.page_title_shop', [
        'h1' => __('Mes avis'),
        'crumbs' => [[__('Mon compte'), route('user.profile')], [__('Mes avis'), null]],
    ])
    <section class="flat-spacing">
        <div class="container">
            <div class="row">
                <div class="col-lg-4 col-xl-3">
                    @include('front.layouts.include.user_profile_sidebar', ['menu' => 'review'])
                </div>
                <div class="col-lg-8 ms-auto">
                    <div class="my-account-content">
                        @forelse ($reviews->filter(fn($r) => $r->product) as $review)
                            @php
                                $p = $review->product;
                                $pname = langConverter($p->en_Product_Name, $p->fr_Product_Name);
                            @endphp
                            <article class="review-card">
                                <a href="{{ route('single.product', $p->en_Product_Slug) }}" title="{{ $pname }}">
                                    <img loading="lazy" width="80" height="80" src="{{ asset(ProductImage() . $p->Primary_Image) }}" alt="{{ $pname }}" title="{{ $pname }}">
                                </a>
                                <div>
                                    <h2 class="h6 fw-medium"><a href="{{ route('single.product', $p->en_Product_Slug) }}" class="link">{{ $pname }}</a></h2>
                                    <div class="star-wrap normal d-flex align-items-center my-1" role="img" aria-label="{{ (int) $review->rating }}/5">
                                        @for ($i = 1; $i <= 5; $i++)<i class="icon icon-Star {{ $i <= (int) $review->rating ? '' : 'cl-text-line' }}"></i>@endfor
                                    </div>
                                    <p class="cl-text-2 mb-1">{{ $review->feedback }}</p>
                                    <p class="text-caption-01 mb-0 {{ $review->status === 'approved' ? 'text-success' : 'cl-text-2' }}">{{ \App\Models\ProductReview::STATUSES[$review->status] ?? '' }}@if ($review->status === 'pending') · {{ __('relecture en cours avant publication') }}@endif</p>
                                </div>
                            </article>
                        @empty
                            <div class="empty-state">
                                <span class="icon icon-NotePencil" aria-hidden="true"></span>
                                <h2 class="h4 mt-16">{{ __('Aucun avis pour le moment') }}</h2>
                                <p class="cl-text-2 mb-20">{{ __('Après une livraison, vous pouvez donner votre avis depuis vos commandes.') }}</p>
                                <a href="{{ route('user.profile.myOrder') }}" class="tf-btn animate-btn">{{ __('Voir mes commandes') }}</a>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
@push('head_css')
    <link rel="stylesheet" href="{{ asset('frontend/amerce/css/pages/shop-pages.css') }}">
@endpush
