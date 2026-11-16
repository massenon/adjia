{{-- Gabarit commun du catalogue : boutique, catégorie, marque, recherche (variantes "left" incluses). --}}
@extends('front.layouts.master')

@php
    use Illuminate\Support\Str;

    $isLeft = Str::contains((string) Route::currentRouteName(), 'left');
    $isBrand = isset($category_m) && $category_m instanceof \App\Models\Admin\Brand;
    $heading = __('Tous nos produits');
    $intro = __('Impression, découpe laser, CNC et décoration 3D : trouvez la création personnalisée qui vous ressemble.');
    $ctx = [];

    if (isset($category_m)) {
        $heading = $isBrand
            ? langConverter($category_m->en_BrandName, $category_m->fr_BrandName)
            : langConverter($category_m->en_Category_Name, $category_m->fr_Category_Name);
        $intro = __('Découvrez notre sélection') . ' ' . $heading . '.';
        $ctx[$isBrand ? 'brand_id' : 'category_id'] = $category_m->id;
    } elseif (isset($search)) {
        $heading = __('Résultats pour') . ' « ' . $search . ' »';
        $intro = $products->total() . ' ' . ($products->total() > 1 ? __('produits trouvés') : __('produit trouvé')) . '.';
        $ctx['search'] = $search;
        if (request('category')) {
            $ctx['category_id'] = request('category');
        }
    }

    $shopUrl = $isLeft ? route('product.list.left.sidebar') : route('all.product');
    $crumbs = [[__('Accueil'), route('front')]];
    if (isset($category_m) || isset($search)) {
        $crumbs[] = [__('Boutique'), $shopUrl];
    }
    $crumbs[] = [$heading, null];

    $filterUrl = $isLeft ? route('product.filtering.left.side') : route('product.filtering');
    $defaultCols = $isLeft ? 2 : 3;
    $currencySign = currencySymbol()[currency()] ?? '';
    $firstProduct = $products->first();
@endphp

@section('title', $heading)
@section('description', $description ?: $intro)
@section('keywords', $keywords ?? '')
@if ($firstProduct)
    @section('og_image', asset(ProductImage() . $firstProduct->Primary_Image))
@endif
@php
    // Les variantes « barre latérale », la recherche et les listes triées/filtrées dupliquent le catalogue : on les exclut de l'index.
    $canonicalBase = $isLeft
        ? (isset($category_m) ? route($isBrand ? 'brand.product' : 'category.product', $category_m->id) : route('all.product'))
        : url()->current();
    $noindex = $isLeft || isset($search) || request()->except('page');
@endphp
@section('canonical', $canonicalBase . ($products->currentPage() > 1 ? '?page=' . $products->currentPage() : ''))
@if ($noindex)
    @section('robots', 'noindex,follow')
@endif
@push('head_links')
    @if ($products->previousPageUrl())
        <link rel="prev" href="{{ $products->previousPageUrl() }}">
    @endif
    @if ($products->nextPageUrl())
        <link rel="next" href="{{ $products->nextPageUrl() }}">
    @endif
@endpush

@section('json_ld')
    <script type="application/ld+json">
    {!! json_encode([
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'CollectionPage',
                'name' => $heading,
                'url' => url()->current(),
                'mainEntity' => [
                    '@type' => 'ItemList',
                    'numberOfItems' => $products->total(),
                    'itemListElement' => $products->values()->map(fn ($p, $i) => [
                        '@type' => 'ListItem',
                        'position' => $products->firstItem() + $i,
                        'url' => route('single.product', $p->en_Product_Slug),
                        'name' => langConverter($p->en_Product_Name, $p->fr_Product_Name),
                    ])->all(),
                ],
            ],
            [
                '@type' => 'BreadcrumbList',
                'itemListElement' => collect($crumbs)->values()->map(fn ($c, $i) => array_filter([
                    '@type' => 'ListItem',
                    'position' => $i + 1,
                    'name' => $c[0],
                    'item' => $c[1] ?? url()->current(),
                ]))->all(),
            ],
        ],
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}
    </script>
@endsection

@push('head_css')
    <link rel="stylesheet" href="{{ asset('frontend/amerce/css/pages/shop.css') }}">
@endpush

@section('content')
    <section class="section-page-title text-center flat-spacing-2 pb-0">
        <div class="container">
            <div class="main-page-title">
                <nav class="breadcrumbs" aria-label="{{ __('Fil d\'Ariane') }}">
                    @foreach ($crumbs as $crumb)
                        @if ($crumb[1])
                            <a href="{{ $crumb[1] }}" class="text-caption-01 cl-text-3 link" title="{{ $crumb[0] }}">{{ $crumb[0] }}</a>
                            <i class="icon icon-CaretRightThin cl-text-3" aria-hidden="true"></i>
                        @else
                            <span class="text-caption-01" aria-current="page">{{ $crumb[0] }}</span>
                        @endif
                    @endforeach
                </nav>
                <h1 class="h3">{{ $heading }}</h1>
                <p class="text-body-1 cl-text-2">{{ $intro }}</p>
            </div>
        </div>
    </section>

    <section class="flat-spacing">
        <div class="container">
            <div class="row" id="shop" data-url="{{ $filterUrl }}" data-cols="{{ $defaultCols }}">
                <div class="col-xl-3">
                    <form id="shopFilters" class="canvas-sidebar sidebar-filter canvas-filter left" action="{{ $shopUrl }}" method="get" onsubmit="return false;">
                        <div class="canvas-wrapper">
                            <div class="canvas-header">
                                <h2 class="h4 title d-none d-xl-block">{{ __('Filtres') }}</h2>
                                <h2 class="h5 title d-xl-none">{{ __('Filtres') }}</h2>
                                <button type="button" class="icon-X2 fs-24 close-filter d-xl-none border-0 bg-transparent" aria-label="{{ __('Fermer les filtres') }}"></button>
                            </div>
                            <div class="canvas-body">
                                @foreach ($ctx as $name => $value)
                                    <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                                @endforeach
                                <input type="hidden" name="sort" value="">

                                <div class="widget-facet">
                                    <div class="facet-title" data-bs-target="#facetCategory" role="button" data-bs-toggle="collapse" aria-expanded="true" aria-controls="facetCategory">
                                        <h3 class="h6">{{ __('Catégories') }}</h3>
                                        <span class="icon icon-CaretDown" aria-hidden="true"></span>
                                    </div>
                                    <div id="facetCategory" class="collapse show">
                                        <ul class="collapse-body filter-group-check group-category">
                                            @foreach ($category as $cat)
                                                @php $catName = langConverter($cat->en_Category_Name, $cat->fr_Category_Name); @endphp
                                                <li class="list-item">
                                                    <a href="{{ route($isLeft ? 'category.product_left' : 'category.product', $cat->id) }}" class="label link" title="{{ $catName }}">
                                                        <span class="cate-text">{{ $catName }}</span>
                                                        <span class="count">({{ $cat->products_count }})</span>
                                                    </a>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </div>
                                </div>

                                <div class="br-line"></div>
                                <div class="widget-facet">
                                    <div class="facet-title" data-bs-target="#facetPrice" role="button" data-bs-toggle="collapse" aria-expanded="true" aria-controls="facetPrice">
                                        <h3 class="h6">{{ __('Prix') }} ({{ $currencySign }})</h3>
                                        <span class="icon icon-CaretDown" aria-hidden="true"></span>
                                    </div>
                                    <div id="facetPrice" class="collapse show">
                                        <div class="collapse-body">
                                            <div class="shop-price-box">
                                                <label class="visually-hidden" for="priceMin">{{ __('Prix minimum') }}</label>
                                                <input type="number" min="0" inputmode="numeric" id="priceMin" name="min" placeholder="{{ __('Min') }}">
                                                <label class="visually-hidden" for="priceMax">{{ __('Prix maximum') }}</label>
                                                <input type="number" min="0" inputmode="numeric" id="priceMax" name="max" placeholder="{{ __('Max') }}">
                                                <button type="button" class="tf-btn small js-shop-apply">{{ __('OK') }}</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                @if ($sizes->isNotEmpty())
                                    <div class="br-line"></div>
                                    <div class="widget-facet">
                                        <div class="facet-title" data-bs-target="#facetSize" role="button" data-bs-toggle="collapse" aria-expanded="true" aria-controls="facetSize">
                                            <h3 class="h6">{{ __('Tailles') }}</h3>
                                            <span class="icon icon-CaretDown" aria-hidden="true"></span>
                                        </div>
                                        <div id="facetSize" class="collapse show">
                                            <ul class="collapse-body filter-group-size">
                                                @foreach ($sizes as $size)
                                                    <li>
                                                        <input class="ip-size d-none" type="checkbox" name="sizes[]" value="{{ $size->id }}" id="size-{{ $size->id }}">
                                                        <label for="size-{{ $size->id }}" class="label-size"><span class="size-text fw-medium">{{ $size->Size }}</span></label>
                                                    </li>
                                                @endforeach
                                            </ul>
                                        </div>
                                    </div>
                                @endif

                                @if ($colors->isNotEmpty())
                                    <div class="br-line"></div>
                                    <div class="widget-facet">
                                        <div class="facet-title" data-bs-target="#facetColor" role="button" data-bs-toggle="collapse" aria-expanded="true" aria-controls="facetColor">
                                            <h3 class="h6">{{ __('Couleurs') }}</h3>
                                            <span class="icon icon-CaretDown" aria-hidden="true"></span>
                                        </div>
                                        <div id="facetColor" class="collapse show">
                                            <ul class="collapse-body filter-group-check group-check-color">
                                                @foreach ($colors as $color)
                                                    <li class="list-item">
                                                        <fieldset class="field-color">
                                                            <input type="checkbox" name="colors[]" value="{{ $color->id }}" class="tf-check" id="color-{{ $color->id }}">
                                                            <label for="color-{{ $color->id }}" class="color" style="background-color: {{ $color->ColorCode }}" title="{{ $color->Name }}"></label>
                                                        </fieldset>
                                                        <label for="color-{{ $color->id }}" class="label">
                                                            <span class="color-text">{{ $color->Name }}</span>
                                                            <span class="count">({{ $color->products_count }})</span>
                                                        </label>
                                                    </li>
                                                @endforeach
                                            </ul>
                                        </div>
                                    </div>
                                @endif

                                @if ($brands->isNotEmpty())
                                    <div class="br-line"></div>
                                    <div class="widget-facet">
                                        <div class="facet-title" data-bs-target="#facetBrand" role="button" data-bs-toggle="collapse" aria-expanded="true" aria-controls="facetBrand">
                                            <h3 class="h6">{{ __('Marques') }}</h3>
                                            <span class="icon icon-CaretDown" aria-hidden="true"></span>
                                        </div>
                                        <div id="facetBrand" class="collapse show">
                                            <ul class="collapse-body filter-group-check">
                                                @foreach ($brands as $brand)
                                                    <li class="list-item">
                                                        <input type="checkbox" name="brands[]" value="{{ $brand->id }}" class="tf-check style-2" id="brand-{{ $brand->id }}">
                                                        <label for="brand-{{ $brand->id }}" class="label">
                                                            <span class="cate-text">{{ langConverter($brand->en_BrandName, $brand->fr_BrandName) }}</span>
                                                            <span class="count">({{ $brand->products_count }})</span>
                                                        </label>
                                                    </li>
                                                @endforeach
                                            </ul>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </form>
                </div>

                <div class="col-xl-9">
                    <div class="tf-shop-control">
                        <button type="button" id="filterShop" class="tf-btn-filter d-xl-none">
                            <span class="icon icon-filter" aria-hidden="true"></span>
                            <span class="text">{{ __('Filtres') }}</span>
                        </button>
                        <div class="tf-control-sorting">
                            <div class="tf-dropdown-sort" data-bs-toggle="dropdown" role="button" tabindex="0" aria-haspopup="true">
                                <div class="btn-select">
                                    <span class="text-sort-value">{{ __('Nouveautés') }}</span>
                                    <span class="icon icon-CaretDown" aria-hidden="true"></span>
                                </div>
                                <div class="dropdown-menu">
                                    <div class="select-item active" data-sort-value=""><span class="text-value-item">{{ __('Nouveautés') }}</span></div>
                                    <div class="select-item" data-sort-value="a-z"><span class="text-value-item">{{ __('Nom, A à Z') }}</span></div>
                                    <div class="select-item" data-sort-value="z-a"><span class="text-value-item">{{ __('Nom, Z à A') }}</span></div>
                                    <div class="select-item" data-sort-value="price-asc"><span class="text-value-item">{{ __('Prix croissant') }}</span></div>
                                    <div class="select-item" data-sort-value="price-desc"><span class="text-value-item">{{ __('Prix décroissant') }}</span></div>
                                </div>
                            </div>
                        </div>
                        <ul class="tf-control-layout" role="toolbar" aria-label="{{ __('Affichage de la grille') }}">
                            <li class="tf-view-layout-switch {{ $defaultCols === 2 ? 'active' : '' }}" data-value-layout="2" role="button" aria-label="{{ __('2 colonnes') }}"><i class="icon-grid-2"></i></li>
                            <li class="tf-view-layout-switch d-none d-md-flex {{ $defaultCols === 3 ? 'active' : '' }}" data-value-layout="3" role="button" aria-label="{{ __('3 colonnes') }}"><i class="icon-grid-3"></i></li>
                            <li class="tf-view-layout-switch d-none d-lg-flex" data-value-layout="4" role="button" aria-label="{{ __('4 colonnes') }}"><i class="icon-grid-4"></i></li>
                        </ul>
                    </div>

                    <div class="wrapper-control-shop">
                        <div class="meta-filter-shop">
                            <button type="button" class="remove-all-filters js-shop-reset" hidden>
                                <i class="icon icon-X2" aria-hidden="true"></i> {{ __('Tout effacer') }}
                            </button>
                        </div>
                        <div id="shopResultsWrap" aria-live="polite">
                            @include('front.pages.product.filter_product', ['filters' => $products, 'cols' => $defaultCols])
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="overlay-filter"></div>
    </section>
@endsection

@push('post_script')
    <script src="{{ asset('frontend/amerce/js/pages/shop.js') }}"></script>
@endpush
