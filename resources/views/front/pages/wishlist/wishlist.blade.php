@extends('front.layouts.master')
@section('title', $title ?? __('Mes favoris'))
@section('description', $description ?? '')
@section('keywords', $keywords ?? '')
@section('robots', 'noindex,follow')
@section('content')
    @include('front.partials.page_title_shop', [
        'h1' => __('Mes favoris'),
        'crumbs' => [[__('Mes favoris'), null]],
        'lead' => __('Retrouvez les produits que vous avez enregistrés.'),
    ])
    @php $items = $wishlists->filter(fn($w) => $w->product); @endphp
    <section class="section-wishlist flat-spacing">
        <div class="container">
            @if ($items->isEmpty())
                @include('front.pages.wishlist.empty-wishlist')
            @else
                <div class="tf-grid-layout tf-col-2 md-col-3 xl-col-4 wrapper-wishlist">
                    @foreach ($items as $wishlist)
                        @include('front.pages.wishlist.wishlist_item', ['wishlist' => $wishlist])
                    @endforeach
                </div>
            @endif
        </div>
    </section>
@endsection
@push('head_css')
    <link rel="stylesheet" href="{{ asset('frontend/amerce/css/pages/shop-pages.css') }}">
@endpush
@push('post_script')
    <script src="{{ asset('frontend/amerce/js/pages/lists.js') }}"></script>
@endpush
