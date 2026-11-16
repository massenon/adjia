{{-- Colonne d'en-tête de la comparaison : $item (CompareList) --}}
@php
    $p = $item->product;
    $pname = langConverter($p->en_Product_Name, $p->fr_Product_Name);
@endphp
<th scope="col" class="compare-col compare-head">
    <div class="compare-item text-center">
        <div class="item_image">
            <a href="{{ route('single.product', $p->en_Product_Slug) }}" title="{{ $pname }}">
                <img loading="lazy" width="276" height="276" src="{{ asset(ProductImage() . $p->Primary_Image) }}" alt="{{ $pname }}" title="{{ $pname }}">
            </a>
            <button type="button" class="remove js-list-remove" data-url="{{ route('compare.delete') }}" data-id="{{ $item->id }}" aria-label="{{ __('Retirer de la comparaison') }} : {{ $pname }}">
                <i class="icon icon-trash" aria-hidden="true"></i>
            </button>
        </div>
        <a href="{{ route('single.product', $p->en_Product_Slug) }}" class="item_name fw-medium lh-24 link">{{ $pname }}</a>
    </div>
</th>
