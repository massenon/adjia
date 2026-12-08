@props(['product', 'lazy' => true])
@php
    $name = langConverter($product->en_Product_Name, $product->fr_Product_Name);
    $link = route('single.product', $product->en_Product_Slug);
    $img = ProductImage() . $product->Primary_Image;
    $hover = $product->Image2 ? ProductImage() . $product->Image2 : $img;
    // Largeurs réellement affichées : ~276 px (bureau), 33vw (tablette), 2 colonnes moins marges (mobile, ~166 px à 412 px).
    $sizes = '(min-width: 1200px) 21vw, (min-width: 768px) 30vw, calc(50vw - 40px)';
    // Pixel transparent : sur écran tactile (sans survol), l'image de survol n'est jamais téléchargée.
    $noHover = 'data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7';
    $hoverSrcset = \App\Support\ResponsiveImage::srcset($hover, [320, 480, 640]);
    $rating = (int) round(\App\Models\ProductReview::approved()->where('product_id', $product->id)->avg('rating'));
    $hasDiscount = $product->Discount_Price && $product->Price && $product->Discount_Price < $product->Price;
@endphp
<div class="card-product wow fadeInUp">
    <div class="card-product_wrapper square">
        <a href="{{ $link }}" class="product-img" title="{{ $name }}">
            <x-front.img class="img-product" :path="$img" :alt="$name" width="330" height="330" :sizes="$sizes" :widths="[320, 480, 640]" :lazy="$lazy" />
            <picture>
                <source media="(hover: none)" srcset="{{ $noHover }}">
                <img class="img-hover" src="{{ \App\Support\ResponsiveImage::url($hover, 480) }}" srcset="{{ $hoverSrcset }}" sizes="{{ $sizes }}"
                    width="330" height="330" alt="{{ $name . ' — vue 2' }}" title="{{ $name . ' — vue 2' }}" decoding="async" loading="lazy">
            </picture>
        </a>
        @if ($product->ItemTag || $hasDiscount)
            <ul class="product-badge_list">
                @if ($hasDiscount)
                    <li class="product-badge_item sale">-{{ round((1 - $product->Discount_Price / $product->Price) * 100) }}%</li>
                @endif
            </ul>
        @endif
        <ul class="product-action_list">
            <li class="wishlist">
                <a href="#" class="hover-tooltip tooltip-left box-icon js-wishlist" data-id="{{ $product->id }}" aria-label="{{ __('Ajouter aux favoris') }}">
                    <span class="icon icon-heart"></span><span class="tooltip">{{ __('Favoris') }}</span>
                </a>
            </li>
            <li class="compare">
                <a href="#" class="hover-tooltip tooltip-left box-icon js-compare" data-id="{{ $product->id }}" aria-label="{{ __('Comparer') }}">
                    <span class="icon icon-ArrowsLeftRight"></span><span class="tooltip">{{ __('Comparer') }}</span>
                </a>
            </li>
        </ul>
        <div class="product-action_bot">
            <a href="{{ $link }}" class="tf-btn btn-white small w-100" title="{{ __('Commander') }} {{ $name }}">{{ __('Commander') }}</a>
        </div>
    </div>
    <div class="card-product_info">
        <a href="{{ $link }}" class="name-product lh-24 fw-medium link-underline-text">{{ $name }}</a>
        @if ($rating > 0)
            <div class="star-wrap d-flex align-items-center" role="img" aria-label="{{ $rating }}/5">
                @for ($i = 1; $i <= 5; $i++)<i class="icon icon-Star {{ $i <= $rating ? '' : 'opacity-25' }}"></i>@endfor
            </div>
        @endif
        <div class="price-wrap">
            @if ($product->isOnRequest())
                <span class="price-new text-primary fw-semibold">{{ __('Sur demande') }}</span>
            @else
            <span class="price-new text-primary fw-semibold">@if ($product->price_from)<span class="text-caption-01 cl-text-2 fw-normal">Dès </span>@endif{{ currencyConverter($product->Discount_Price ?: $product->Price) }}</span>
            @if ($hasDiscount)
                <span class="price-old text-caption-01 cl-text-3">{{ currencyConverter($product->Price) }}</span>
            @endif
            @endif
        </div>
    </div>
</div>
