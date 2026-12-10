{{-- Carte favori : $wishlist --}}
@php $pname = langConverter($wishlist->product->en_Product_Name, $wishlist->product->fr_Product_Name); @endphp
<div class="position-relative">
    <x-front.product-card :product="$wishlist->product" />
    <div class="d-grid gap-2 mt-12">
        @if ($wishlist->product->isOnRequest())
            <a href="{{ route('single.product', $wishlist->product->en_Product_Slug) }}" class="tf-btn animate-btn small" aria-label="{{ __('Demander un devis') }} : {{ $pname }}">{{ __('Demander un devis') }}</a>
        @elseif (! cartEnabled())
            <a href="{{ route('single.product', $wishlist->product->en_Product_Slug) }}" class="tf-btn animate-btn small" aria-label="{{ __('Voir le produit') }} : {{ $pname }}">{{ __('Voir le produit') }}</a>
        @else
            <button type="button" class="tf-btn animate-btn small js-add-to-cart" data-id="{{ $wishlist->product->id }}" aria-label="{{ __('Ajouter au panier') }} : {{ $pname }}">{{ __('Ajouter au panier') }}</button>
        @endif
        <button type="button" class="tf-btn btn-stroke small js-list-remove" data-url="{{ route('wishlist.delete') }}" data-id="{{ $wishlist->id }}" aria-label="{{ __('Retirer des favoris') }} : {{ $pname }}">{{ __('Retirer des favoris') }}</button>
    </div>
</div>
