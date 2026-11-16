@php
    $subtotal = 0;
    $whatsapp = app(\App\Http\Services\WhatsappOrderService::class);
    $waLink = $whatsapp->isConfigured() ? $whatsapp->cartLink($content) : null;
@endphp
@if ($content->count())
    <div class="tf-mini-cart-wrap">
        <div class="tf-mini-cart-main">
            <div class="tf-mini-cart-sroll">
                <div class="tf-mini-cart-items">
                    @foreach ($content as $item)
                        @php $subtotal += $item->price * $item->qty; @endphp
                        <div class="tf-mini-cart-item" data-row="{{ $item->rowId }}">
                            <div class="tf-mini-cart-image">
                                <img loading="lazy" width="100" height="133"
                                    src="{{ asset(ProductImage() . $item->options->image) }}"
                                    alt="{{ $item->name }}" title="{{ $item->name }}">
                            </div>
                            <div class="tf-mini-cart-info">
                                <a href="{{ route('single.product', $item->options->slug) }}" class="name fw-medium link text-line-clamp-1">{{ $item->name }}</a>
                                @if ($item->options->size)
                                    <p class="text-caption-01 cl-text-3 mb-4">{{ __('Taille') }} : {{ $item->options->size }}</p>
                                @endif
                                <div class="price-wrap mb-8">
                                    <span class="price-new text-primary fw-semibold">{{ currencyConverter($item->price) }}</span>
                                </div>
                                <div class="d-flex align-items-center justify-content-between">
                                    <div class="wg-quantity small" data-row="{{ $item->rowId }}">
                                        <button type="button" class="btn-quantity js-cart-dec" data-row="{{ $item->rowId }}" data-qty="{{ $item->qty }}" aria-label="{{ __('Diminuer') }}">−</button>
                                        <input class="quantity-product" type="text" value="{{ $item->qty }}" readonly aria-label="{{ __('Quantité') }}">
                                        <button type="button" class="btn-quantity js-cart-inc" data-row="{{ $item->rowId }}" aria-label="{{ __('Augmenter') }}">+</button>
                                    </div>
                                    <button type="button" class="link text-decoration-underline text-caption-01 js-cart-remove" data-row="{{ $item->rowId }}">{{ __('Retirer') }}</button>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
        <div class="tf-mini-cart-bottom">
            <div class="tf-cart-totals-discounts d-flex justify-content-between mb-16">
                <h3 class="h5 fw-medium">{{ __('Sous-total') }}</h3>
                <span class="h5 fw-medium text-primary">{{ currencyConverter($subtotal) }}</span>
            </div>
            <p class="text-caption-01 cl-text-3 mb-16">{{ __('Taxes et frais de livraison calculés à la validation.') }}</p>
            <div class="d-grid gap-2">
                <a href="{{ route('cart.content') }}" class="tf-btn btn-stroke w-100">{{ __('Voir le panier') }}</a>
                <a href="{{ route('checkout') }}" class="tf-btn animate-btn w-100">{{ __('Commander') }}</a>
                @if ($waLink)
                    <a href="{{ $waLink }}" target="_blank" rel="noopener" class="tf-btn btn-whatsapp w-100"><i class="icon-whatsapp-brand" aria-hidden="true"></i>{{ __('Commander via WhatsApp') }}</a>
                @endif
            </div>
        </div>
    </div>
@else
    <div class="tf-mini-cart-wrap wrap-empty_text">
        <div class="box-text_empty type-shop_cart">
            <div class="shop-empty_top">
                <span class="icon"><i class="icon-Handbag"></i></span>
                <h3 class="text-emp h4">{{ __('Votre panier est vide') }}</h3>
                <p class="cl-text-2">{{ __('Parcourez nos créations personnalisées pour trouver le produit idéal.') }}</p>
            </div>
            <div class="shop-empty_bot">
                <a href="{{ route('all.product') }}" class="tf-btn animate-btn">{{ __('Voir les produits') }}</a>
                <a href="{{ route('front') }}" class="tf-btn btn-stroke">{{ __("Retour à l'accueil") }}</a>
            </div>
        </div>
    </div>
@endif
