@extends('front.layouts.master')
@section('title', $title ?? __('Comparer les produits'))
@section('description', $description ?? '')
@section('keywords', $keywords ?? '')
@section('robots', 'noindex,follow')
@section('content')
    @include('front.partials.page_title_shop', [
        'h1' => __('Comparer les produits'),
        'crumbs' => [[__('Comparaison'), null]],
        'lead' => __('Comparez prix, couleurs et disponibilité côte à côte.'),
    ])
    @php $items = $comparelists->filter(fn($c) => $c->product); @endphp
    <div class="flat-spacing">
        <div class="container">
            @if ($items->isEmpty())
                @include('front.pages.compare.empty-compare')
            @else
                <div class="tf-table-compare overflow-auto">
                    <table>
                        <caption class="visually-hidden">{{ __('Tableau comparatif des produits') }}</caption>
                        <thead>
                            <tr class="compare-row">
                                <th scope="col" class="compare-col"><span class="visually-hidden">{{ __('Critère') }}</span></th>
                                @foreach ($items as $item)
                                    @include('front.pages.compare.compare_item', ['item' => $item])
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            <tr class="compare-row">
                                <th scope="row" class="compare-col compare-title">{{ __('Note') }}</th>
                                @foreach ($items as $item)
                                    @php $rate = (int) round(\App\Models\ProductReview::approved()->where('product_id', $item->product->id)->avg('rating')); @endphp
                                    <td class="compare-col">
                                        @if ($rate > 0)
                                            <div class="star-wrap normal d-flex align-items-center" role="img" aria-label="{{ $rate }}/5">
                                                @for ($i = 1; $i <= 5; $i++)<i class="icon icon-Star {{ $i <= $rate ? '' : 'cl-text-line' }}"></i>@endfor
                                            </div>
                                        @else
                                            <span class="cl-text-3">{{ __('Aucun avis') }}</span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                            <tr class="compare-row">
                                <th scope="row" class="compare-col compare-title">{{ __('Prix') }}</th>
                                @foreach ($items as $item)
                                    <td class="compare-col compare-value"><x-front.product-price :product="$item->product" class="fw-semibold text-primary" /></td>
                                @endforeach
                            </tr>
                            <tr class="compare-row">
                                <th scope="row" class="compare-col compare-title">{{ __('Description') }}</th>
                                @foreach ($items as $item)
                                    <td class="compare-col compare-value"><span>{{ \Illuminate\Support\Str::limit(strip_tags(langConverter($item->product->en_About, $item->product->fr_About)), 140) }}</span></td>
                                @endforeach
                            </tr>
                            <tr class="compare-row">
                                <th scope="row" class="compare-col compare-title">{{ __('Couleurs') }}</th>
                                @foreach ($items as $item)
                                    <td class="compare-col compare-value"><span>{{ $item->product->colors->pluck('Name')->implode(', ') ?: '—' }}</span></td>
                                @endforeach
                            </tr>
                            <tr class="compare-row">
                                <th scope="row" class="compare-col compare-title">{{ __('Disponibilité') }}</th>
                                @foreach ($items as $item)
                                    <td class="compare-col compare-value"><span>{{ $item->product->Quantity > 0 ? __('En stock') : __('Sur commande') }}</span></td>
                                @endforeach
                            </tr>
                            <tr class="compare-row">
                                <th scope="row" class="compare-col compare-title">{{ __('Panier') }}</th>
                                @foreach ($items as $item)
                                    <td class="compare-col">
                                        @if ($item->product->isOnRequest())
                                            <a href="{{ route('single.product', $item->product->en_Product_Slug) }}" class="tf-btn animate-btn small">{{ __('Demander un devis') }}</a>
                                        @elseif (! cartEnabled())
                                            <a href="{{ route('single.product', $item->product->en_Product_Slug) }}" class="tf-btn animate-btn small">{{ __('Voir le produit') }}</a>
                                        @else
                                            <button type="button" class="tf-btn animate-btn small js-add-to-cart" data-id="{{ $item->product->id }}">{{ __('Ajouter au panier') }}</button>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
@endsection
@push('head_css')
    <link rel="stylesheet" href="{{ asset('frontend/amerce/css/pages/shop-pages.css') }}">
@endpush
@push('post_script')
    <script src="{{ asset('frontend/amerce/js/pages/lists.js') }}"></script>
@endpush
