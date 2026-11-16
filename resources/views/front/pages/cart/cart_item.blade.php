{{-- Ligne du panier : $item (Gloudemans CartItem) --}}
@php
    $slug = $item->options->slug ?? '';
    $link = $slug ? route('single.product', $slug) : '#';
    $img = asset(ProductImage() . $item->options->image);
@endphp
<tr class="tf-cart_item each-prd" data-row="{{ $item->rowId }}">
    <td class="cart_product">
        <a href="{{ $link }}" class="img-prd" title="{{ $item->name }}">
            <img loading="lazy" width="100" height="133" src="{{ $img }}" alt="{{ $item->name }}" title="{{ $item->name }}">
        </a>
        <div class="infor-prd">
            <a href="{{ $link }}" class="prd_name fw-medium link lh-24">{{ $item->name }}</a>
            @if ($item->options->size)
                <div class="text-caption-01"><span class="cl-text-3">{{ __('Taille') }} :</span> {{ $item->options->size }}</div>
            @endif
            @if ($item->options->color)
                <div class="text-caption-01"><span class="cl-text-3">{{ __('Couleur') }} :</span>
                    <span class="cart-swatch" style="background:{{ $item->options->color }}" role="img" aria-label="{{ __('Couleur') }} {{ $item->options->color }}"></span>
                </div>
            @endif
            <button type="button" class="cart_remove tf-btn-line-3 type-primary remove js-cart-remove" data-row="{{ $item->rowId }}" aria-label="{{ __('Retirer') }} {{ $item->name }}">
                <span class="text-caption-01 fw-semibold">{{ __('Retirer') }}</span>
            </button>
        </div>
    </td>
    <td class="cart_price each-price fw-semibold text-primary" data-cart-title="{{ __('Prix') }}">
        {{ currencyConverter($item->price) }}
    </td>
    <td class="cart_quantity" data-cart-title="{{ __('Quantité') }}">
        <div class="wg-quantity">
            <button type="button" class="btn-quantity js-cart-dec" data-row="{{ $item->rowId }}" data-qty="{{ $item->qty }}" aria-label="{{ __('Diminuer la quantité') }}"><i class="icon icon-minus" aria-hidden="true"></i></button>
            <input class="quantity-product" type="text" value="{{ $item->qty }}" readonly aria-label="{{ __('Quantité') }} {{ $item->name }}">
            <button type="button" class="btn-quantity js-cart-inc" data-row="{{ $item->rowId }}" aria-label="{{ __('Augmenter la quantité') }}"><i class="icon icon-plus" aria-hidden="true"></i></button>
        </div>
    </td>
    <td data-cart-title="{{ __('Total') }}">
        <div class="cart_total fw-semibold text-primary cart-line-total">{{ currencyConverter($item->price * $item->qty) }}</div>
    </td>
</tr>
