{{-- Lignes et totaux d'une commande : $order, $withReview (bool) --}}
<div class="overflow-auto">
    <table class="tf-table-page-cart">
        <caption class="visually-hidden">{{ __('Détail de la commande') }} {{ $order->Order_Number }}</caption>
        <thead>
            <tr>
                <th scope="col"><span class="h6 fw-medium">{{ __('Produit') }}</span></th>
                <th scope="col"><span class="h6 fw-medium">{{ __('Prix') }}</span></th>
                <th scope="col"><span class="h6 fw-medium">{{ __('Qté') }}</span></th>
                <th scope="col" class="text-end"><span class="h6 fw-medium">{{ __('Sous-total') }}</span></th>
                @if (!empty($withReview))
                    <th scope="col"><span class="h6 fw-medium">{{ __('Avis') }}</span></th>
                @endif
            </tr>
        </thead>
        <tbody>
            @foreach ($order->order_details as $od)
                @php
                    $p = $od->product;
                    $pname = $p ? langConverter($p->en_Product_Name, $p->fr_Product_Name) : __('Produit supprimé');
                @endphp
                <tr class="tf-cart_item">
                    <td class="cart_product">
                        @if ($p)
                            <a href="{{ route('single.product', $p->en_Product_Slug) }}" class="img-prd" title="{{ $pname }}">
                                <img loading="lazy" width="64" height="64" src="{{ asset(ProductImage() . $p->Primary_Image) }}" alt="{{ $pname }}" title="{{ $pname }}">
                            </a>
                        @endif
                        <div class="infor-prd"><span class="prd_name fw-medium lh-24">{{ $pname }}</span></div>
                    </td>
                    <td data-cart-title="{{ __('Prix') }}" class="fw-semibold text-primary">{{ currencyConverter($od->Price) }}</td>
                    <td data-cart-title="{{ __('Qté') }}">{{ $od->Quantity }}</td>
                    <td data-cart-title="{{ __('Sous-total') }}" class="text-end fw-semibold text-primary">{{ currencyConverter($od->Total_Price) }}</td>
                    @if (!empty($withReview))
                        <td>
                            @if (hasPerviousReview($od->Product_Id) == 1)
                                <span class="text-caption-01 cl-text-2">{{ __('Avis envoyé') }}</span>
                            @else
                                <button type="button" class="tf-btn btn-stroke small" data-bs-toggle="modal" data-bs-target="#writeReviewModal{{ $od->id }}">{{ __('Donner mon avis') }}</button>
                            @endif
                        </td>
                    @endif
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
<table class="summary-table mt-20">
    <tbody>
        <tr><td>{{ __('Sous-total') }}</td><td class="text-end">{{ currencyConverter($order->Sub_Total) }}</td></tr>
        <tr><td>{{ __('Taxes') }}</td><td class="text-end">{{ currencyConverter($order->Tax) }}</td></tr>
        <tr><td>{{ __('Livraison') }}</td><td class="text-end">{{ currencyConverter($order->Delivery_Charge) }}</td></tr>
        <tr><td>{{ __('Réduction') }}</td><td class="text-end">-{{ currencyConverter($order->Coupon_Amount) }}</td></tr>
        <tr class="total"><td>{{ __('Total') }}</td><td class="text-end">{{ currencyConverter($order->Grand_Total) }}</td></tr>
    </tbody>
</table>
