@props(['product', 'class' => 'price-new text-primary fw-semibold'])
{{-- Prix d'un produit : « À partir de N FCFA » (prix de départ), « Sur demande », ou le prix ferme avec son ancien prix barré. --}}
@php($ancien = ! $product->isOnRequest() && $product->Discount_Price && $product->Price && $product->Discount_Price < $product->Price)
@if ($product->hasStartingPrice())
    <span {{ $attributes->merge(['class' => $class]) }}><span class="text-caption-01 cl-text-2 fw-normal">{{ __('À partir de') }} </span>{{ currencyConverter($product->prix_a_partir_de) }}</span>
@elseif ($product->isOnRequest())
    <span {{ $attributes->merge(['class' => $class]) }}>{{ __('Sur demande') }}</span>
@else
    <span {{ $attributes->merge(['class' => $class]) }}>@if ($product->price_from)<span class="text-caption-01 cl-text-2 fw-normal">{{ __('À partir de') }} </span>@endif{{ currencyConverter($product->Discount_Price ?: $product->Price) }}</span>
    @if ($ancien)<span class="price-old text-caption-01 cl-text-3">{{ currencyConverter($product->Price) }}</span>@endif
@endif
