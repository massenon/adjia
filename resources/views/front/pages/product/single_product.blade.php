@extends('front.layouts.master')

@php
    $p = $products;
    $name = langConverter($p->en_Product_Name, $p->fr_Product_Name);
    $about = langConverter($p->en_About, $p->fr_About);
    $catName = $p->category ? langConverter($p->category->en_Category_Name, $p->category->fr_Category_Name) : null;
    $catUrl = $p->category ? route('category.product', $p->category) : null;
    $brandName = $p->brand ? langConverter($p->brand->en_BrandName, $p->brand->fr_BrandName) : null;

    // Galerie : image principale puis images secondaires distinctes.
    $files = collect([$p->Primary_Image, $p->Image2, $p->Image3, $p->Image4, $p->Image5])->filter()->unique()->values();
    $images = $files->map(fn ($f) => asset(ProductImage() . $f));
    $mainImage = $images->first();

    $hasDiscount = $p->Discount_Price && $p->Price && $p->Discount_Price < $p->Price;
    $unitPrice = $p->Discount_Price ?: $p->Price;
    $onRequest = $p->isOnRequest();
    // Panier désactivable depuis l'administration : sans lui, seuls WhatsApp et le devis restent proposés.
    $cartOn = cartEnabled();
    $inStock = $p->Quantity > 0;
    $shippingCharge = \App\Models\DeliveryCharge::where('country', 'Benin')->where('status', ACTIVE)->value('charge');
    $reviews = $p->product_reviews;
    $reviewCount = $reviews->count();
    $rating = $reviewCount ? round($reviews->avg('rating'), 1) : 0;
    $productUrl = route('single.product', $p->en_Product_Slug);
    $waNumber = app(\App\Http\Services\WhatsappOrderService::class)->number();
    $waText = rawurlencode(__('Bonjour, je souhaite commander') . ' « ' . $name . ' » : ' . $productUrl);

    // Réalisations vidéo liées à ce produit (relation chargée une seule fois par le contrôleur) : 4 au plus sur la fiche (une rangée), le reste sur la page Nos réalisations.
    $realisationsLiees = $p->realisationsLiees();
    $realisationsAffichees = $realisationsLiees->take(4);

    $crumbs = [[__('Accueil'), route('front')], [__('Boutique'), route('all.product')]];
    if ($catName) {
        $crumbs[] = [$catName, $catUrl];
    }
    $crumbs[] = [$name, null];
@endphp

@section('title', $name)
@section('description', $description)
@section('keywords', $keywords)
@section('og_image', $mainImage)
@section('og_type', 'product')

@section('json_ld')
    <script type="application/ld+json">
    {!! json_encode(array_filter([
        '@' . 'context' => 'https://schema.org',
        '@graph' => [
            array_filter([
                '@type' => 'Product',
                '@id' => $productUrl . '#product',
                'name' => $name,
                'description' => $description,
                'sku' => 'ADJ-' . $p->id,
                'image' => $images->all(),
                'url' => $productUrl,
                'category' => $catName,
                'brand' => $brandName ? ['@type' => 'Brand', 'name' => $brandName] : null,
                'offers' => $onRequest ? $p->startingPriceOffer() : array_filter([
                    '@type' => 'Offer',
                    'url' => $productUrl,
                    'priceCurrency' => 'XOF',
                    'price' => (string) round($unitPrice),
                    'availability' => 'https://schema.org/' . ($inStock ? 'InStock' : 'OutOfStock'),
                    'itemCondition' => 'https://schema.org/NewCondition',
                    'priceValidUntil' => now()->addYear()->toDateString(),
                    'validFrom' => optional($p->created_at)->toDateString() ?: now()->toDateString(),
                    'seller' => ['@id' => url('/') . '#organization'],
                    // Politique de retour : 7 jours, frais de retour à la charge du client (à tenir aligné avec la page Livraison et retours).
                    'hasMerchantReturnPolicy' => [
                        '@type' => 'MerchantReturnPolicy',
                        'applicableCountry' => 'BJ',
                        'returnPolicyCategory' => 'https://schema.org/MerchantReturnFiniteReturnWindow',
                        'merchantReturnDays' => 7,
                        'returnMethod' => 'https://schema.org/ReturnByMail',
                        'returnFees' => 'https://schema.org/ReturnShippingFees',
                    ],
                    // Livraison au Bénin : tarif lu dans l'administration (pays « Benin »), 1 jour de préparation, 1 à 3 jours de transit.
                    'shippingDetails' => $shippingCharge === null ? null : [
                        '@type' => 'OfferShippingDetails',
                        'shippingRate' => ['@type' => 'MonetaryAmount', 'value' => (string) round($shippingCharge), 'currency' => 'XOF'],
                        'shippingDestination' => ['@type' => 'DefinedRegion', 'addressCountry' => 'BJ'],
                        'deliveryTime' => [
                            '@type' => 'ShippingDeliveryTime',
                            'handlingTime' => ['@type' => 'QuantitativeValue', 'minValue' => 0, 'maxValue' => 1, 'unitCode' => 'DAY'],
                            'transitTime' => ['@type' => 'QuantitativeValue', 'minValue' => 1, 'maxValue' => 3, 'unitCode' => 'DAY'],
                        ],
                    ],
                ]),
                'aggregateRating' => $reviewCount ? [
                    '@type' => 'AggregateRating',
                    'ratingValue' => $rating,
                    'reviewCount' => $reviewCount,
                ] : null,
                'review' => $reviewCount ? $reviews->take(5)->map(fn ($r) => [
                    '@type' => 'Review',
                    'author' => ['@type' => 'Person', 'name' => optional($r->user)->name ?: __('Client')],
                    'reviewRating' => ['@type' => 'Rating', 'ratingValue' => (int) $r->rating],
                    'reviewBody' => $r->feedback,
                    'datePublished' => optional($r->created_at)->toDateString(),
                ])->values()->all() : null,
            ]),
            [
                '@type' => 'BreadcrumbList',
                'itemListElement' => collect($crumbs)->values()->map(fn ($c, $i) => array_filter([
                    '@type' => 'ListItem',
                    'position' => $i + 1,
                    'name' => $c[0],
                    'item' => $c[1] ?? $productUrl,
                ]))->all(),
            ],
        ],
    ]), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}
    </script>
    @foreach ($realisationsAffichees as $v)
        <script type="application/ld+json">
        {!! json_encode(array_filter([
            '@' . 'context' => 'https://schema.org',
            '@type' => 'VideoObject',
            'name' => $v->titre,
            'description' => $v->description ?: $v->titre,
            'thumbnailUrl' => $v->affiche ? [asset($v->affiche)] : null,
            'uploadDate' => $v->created_at->toIso8601String(),
            'contentUrl' => $v->urlFichier(),
            'publisher' => ['@id' => url('/') . '#organization'],
        ]), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}
        </script>
    @endforeach
@endsection

@push('head_css')
    <link rel="stylesheet" href="{{ asset('frontend/amerce/css/drift-basic.min.css') }}">
    <link rel="stylesheet" href="{{ asset('frontend/amerce/css/photoswipe.css') }}">
    <link rel="stylesheet" href="{{ asset('frontend/amerce/css/pages/shop.css') }}">
    @if ($realisationsAffichees->isNotEmpty())
        <link rel="stylesheet" href="{{ asset('frontend/amerce/css/pages/showcase.css') }}?v={{ filemtime(public_path('frontend/amerce/css/pages/showcase.css')) }}">
    @endif
@endpush

@section('content')
    <div class="container pt-24">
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
    </div>

    <section class="section-product-single tf-main-product section-image-zoom flat-spacing">
        <div class="container">
            <div class="row">
                <div class="col-md-6">
                    <div class="tf-product-media-wrap sticky-top">
                        <div class="product-thumbs-slider style-row row_left">
                            <div class="flat-wrap-media-product">
                                <div dir="ltr" class="swiper tf-product-media-main" id="gallery-swiper-started" data-spacing="0">
                                    <div class="swiper-wrapper">
                                        @foreach ($images as $i => $src)
                                            <div class="swiper-slide">
                                                <a href="{{ $src }}" target="_blank" rel="noopener" class="item" data-pswp-width="900" data-pswp-height="900" title="{{ $name }}">
                                                    <x-front.img class="tf-image-zoom" :path="ProductImage() . $files[$i]" :alt="$name . ' — vue ' . ($i + 1)" width="576" height="576"
                                                        sizes="(min-width: 768px) 45vw, 100vw" :widths="[480, 640, 960]" :priority="$i === 0" :lazy="$i > 0" data-zoom="{{ $src }}" />
                                                </a>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                            <div dir="ltr" class="swiper tf-product-media-thumbs other-image-zoom" data-direction="vertical" data-preview="5">
                                    <div class="swiper-wrapper">
                                        @foreach ($images as $i => $src)
                                            <div class="swiper-slide">
                                                <div class="item">
                                                    <x-front.img :path="ProductImage() . $files[$i]" :alt="$name . ' — miniature ' . ($i + 1)" width="82" height="82" sizes="82px" :widths="[160]" />
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="tf-product-info-wrap position-relative mt-md-0">
                        <div class="tf-zoom-main sticky-top"></div>
                        <div class="tf-product-info-list other-image-zoom">
                            <div class="tf-product-info-heading">
                                @if ($catName)
                                    <p class="product-infor-cate text-caption-01 mb-4">
                                        <a href="{{ $catUrl }}" class="link" title="{{ $catName }}">{{ $catName }}</a>
                                    </p>
                                @endif
                                <h1 class="h3 product-infor-name mb-12">{{ $name }}</h1>
                                <div class="product-infor-meta mb-20">
                                    <div class="meta_rate">
                                        <div class="star-wrap normal d-flex align-items-center" role="img" aria-label="{{ $rating }}/5">
                                            @for ($i = 1; $i <= 5; $i++)<i class="icon icon-Star {{ $i <= round($rating) ? '' : 'opacity-25' }}"></i>@endfor
                                        </div>
                                        <span class="text-caption-01 cl-text-2">({{ $reviewCount }} {{ __('avis') }})</span>
                                    </div>
                                    <div class="br-line type-vertical"></div>
                                    <div class="meta_prd_code text-caption-01">
                                        <span class="cl-text-2">{{ __('Réf.') }}</span>
                                        <span>ADJ-{{ $p->id }}</span>
                                    </div>
                                    @if ($brandName)
                                        <div class="br-line type-vertical"></div>
                                        <a href="{{ route('brand.product', $p->brand) }}" class="text-caption-01 link" title="{{ $brandName }}">{{ $brandName }}</a>
                                    @endif
                                </div>
                                <div class="product-infor-price mb-12">
                                    <p class="product-price-now">@if ($onRequest)<x-front.product-price :product="$p" class="" />@else @if ($p->price_from)<span class="text-caption-01 cl-text-2 fw-normal">À partir de </span>@endif{{ currencyConverter($unitPrice) }}@endif</p>
                                    @if ($hasDiscount && ! $onRequest)
                                        <div class="br-line type-vertical"></div>
                                        <p class="cl-text-3 text-decoration-line-through">{{ currencyConverter($p->Price) }}</p>
                                        <span class="badge-sale text-white fw-semibold text-caption-02">-{{ round((1 - $p->Discount_Price / $p->Price) * 100) }}%</span>
                                    @endif
                                </div>
                                @if ($about)
                                    <p class="product-infor-desc cl-text-2 mb-12">{{ $about }}</p>
                                @endif
                                <p class="product-stock {{ $inStock ? 'in' : 'out' }}">
                                    <i class="icon {{ $inStock ? 'icon-CheckCircle' : 'icon-X2' }}" aria-hidden="true"></i>
                                    {{ $inStock ? __('En stock') : __('Rupture de stock') }}
                                </p>
                            </div>

                            <div class="br-line"></div>
                            <div class="tf-product-variant">
                                @if ($p->colors->isNotEmpty())
                                    <div class="variant-picker-item variant-color">
                                        <div class="variant-picker-label">
                                            <div>{{ __('Couleur :') }}
                                                <span class="variant-picker-label-value value-currentColor text-capitalize fw-medium">{{ $p->colors->first()->Name }}</span>
                                            </div>
                                        </div>
                                        <div class="variant-picker-values">
                                            @foreach ($p->colors as $color)
                                                <button type="button" class="hover-tooltip tooltip-bot color-btn {{ $loop->first ? 'active' : '' }}"
                                                    data-color="{{ $color->Name }}" data-color-id="{{ $color->id }}" aria-label="{{ $color->Name }}">
                                                    <span class="check-color" style="background-color: {{ $color->ColorCode }}"></span>
                                                    <span class="tooltip">{{ $color->Name }}</span>
                                                </button>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif
                                @if ($p->sizes->isNotEmpty())
                                    <div class="variant-picker-item variant-size">
                                        <div class="variant-picker-label">
                                            <div>{{ __('Taille :') }}
                                                <span class="variant-picker-label-value value-currentSize text-capitalize fw-medium">{{ $p->sizes->first()->Size }}</span>
                                            </div>
                                        </div>
                                        <div class="variant-picker-values">
                                            @foreach ($p->sizes as $size)
                                                <button type="button" class="size-btn {{ $loop->first ? 'active' : '' }}"
                                                    data-size="{{ $size->Size }}" data-size-id="{{ $size->id }}" data-price="{{ $unitPrice }}">{{ $size->Size }}</button>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif
                                <div class="tf-product-total-quantity">
                                    @if (! $onRequest && $cartOn)
                                    <p>{{ __('Quantité :') }}</p>
                                    <div class="group-action">
                                        <div class="wg-quantity">
                                            <button type="button" class="btn-quantity btn-decrease" aria-label="{{ __('Diminuer la quantité') }}"><i class="icon icon-minus"></i></button>
                                            <input class="quantity-product" id="productQty" type="text" inputmode="numeric" name="quantity" value="1" aria-label="{{ __('Quantité') }}">
                                            <button type="button" class="btn-quantity btn-increase" aria-label="{{ __('Augmenter la quantité') }}"><i class="icon icon-plus"></i></button>
                                        </div>
                                        <button type="button" class="btn-action-price js-add-to-cart tf-btn type-xl animate-btn w-100"
                                            data-id="{{ $p->id }}" data-qty-input="#productQty" {{ !$inStock ? 'disabled' : '' }}>
                                            {{ __('Ajouter au panier') }}
                                        </button>
                                    </div>
                                    @endif
                                    <div class="product-order-row">
                                        @if (! $onRequest && $cartOn)
                                        <button type="button" class="js-add-to-cart tf-btn type-xl btn-primary animate-btn"
                                            data-id="{{ $p->id }}" data-qty-input="#productQty" data-redirect="{{ route('checkout') }}" {{ !$inStock ? 'disabled' : '' }}>
                                            {{ __('Commander') }}
                                        </button>
                                        @endif
                                        @if ($waNumber)
                                            <a href="https://wa.me/{{ $waNumber }}?text={{ $waText }}" target="_blank" rel="noopener"
                                                class="tf-btn type-xl btn-whatsapp" title="{{ __('Commander via WhatsApp') }}"><i class="icon-whatsapp-brand" aria-hidden="true"></i>
                                                {{ __('Commander via WhatsApp') }}
                                            </a>
                                        @endif
                                        <a href="{{ route('contact.us') }}#contact-form" class="tf-btn type-xl {{ $onRequest ? 'btn-primary animate-btn' : 'btn-stroke' }}" data-quote-open data-quote-service="autre" data-quote-product="{{ $name }}"
                                            title="{{ __('Demander un devis gratuit pour ce produit') }}">{{ __('Demander un devis') }}</a>
                                    </div>
                                </div>
                            </div>

                            <div class="tf-product-extra-link">
                                <a href="#" class="product-extra-icon link js-compare" data-id="{{ $p->id }}"><i class="icon icon-ArrowsLeftRight"></i>{{ __('Comparer') }}</a>
                                <a href="#" class="product-extra-icon link js-wishlist" data-id="{{ $p->id }}"><i class="icon icon-heart"></i>{{ __('Ajouter aux favoris') }}</a>
                                <a href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode($productUrl) }}" target="_blank" rel="noopener" class="product-extra-icon link" title="{{ __('Partager sur Facebook') }}"><i class="icon icon-ShareNetwork"></i>{{ __('Partager') }}</a>
                            </div>
                            <div class="br-line"></div>
                            <div class="tf-product-delivery-return">
                                <div class="product-delivery">
                                    <i class="icon icon-Timer" aria-hidden="true"></i>
                                    <p>{{ __('Livraison estimée :') }} <span class="fw-semibold">{{ $p->deliveryEstimate() }}</span></p>
                                </div>
                                <div class="product-delivery return">
                                    <i class="icon icon-Truck" aria-hidden="true"></i>
                                    <p>{{ __('Frais de livraison :') }}
                                        <span class="fw-semibold">{{ !empty(allsetting()['shipping_free_text']) ? allsetting()['shipping_free_text'] : currencyConverter(allsetting()['shipping_charge']) }}</span>
                                    </p>
                                </div>
                                <div class="product-delivery return">
                                    <i class="icon icon-Package" aria-hidden="true"></i>
                                    <p>{{ __('Chaque commande est soigneusement emballée.') }}</p>
                                </div>
                            </div>
                            @if ($p->product_tags->isNotEmpty())
                                <ul class="d-flex flex-wrap gap-8 mt-16 list-unstyled">
                                    @foreach ($p->product_tags as $tag)
                                        <li><a href="{{ route('category.search', ['search' => $tag->tag]) }}" class="tf-btn-line-2 text-caption-01" title="{{ $tag->tag }}">#{{ $tag->tag }}</a></li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <div class="tf-sticky-btn-atc">
        <div class="container">
            <div class="tf-height-observer w-100 d-flex align-items-center">
                <div class="tf-sticky-atc-product d-flex align-items-center">
                    <div class="atc-product-side">
                        <div class="prd_img">
                            <img loading="lazy" width="60" height="60" src="{{ $mainImage }}" alt="{{ $name }}" title="{{ $name }}">
                        </div>
                        <div class="prd_info d-none d-lg-grid">
                            <p class="name__prd fw-medium lh-24">{{ $name }}</p>
                            <p class="price__prd fw-semibold">@if ($onRequest)<x-front.product-price :product="$p" class="" />@else{{ currencyConverter($unitPrice) }}@endif</p>
                        </div>
                    </div>
                </div>
                <div class="tf-sticky-atc-infos">
                    @if ($onRequest || ! $cartOn)
                        <a href="{{ route('contact.us') }}#contact-form" class="tf-btn animate-btn btn-add-to-cart" data-quote-open data-quote-service="autre" data-quote-product="{{ $name }}">{{ __('Demander un devis') }}</a>
                    @else
                        <button type="button" class="tf-btn animate-btn btn-add-to-cart js-add-to-cart"
                            data-id="{{ $p->id }}" data-qty-input="#productQty" {{ !$inStock ? 'disabled' : '' }}>
                            {{ __('Ajouter au panier') }} — {{ currencyConverter($unitPrice) }}
                        </button>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <section class="section-product-description flat-spacing flat-animate-tab">
        <div class="container">
            <ul class="tab-btn-wrap-v1" role="tablist">
                <li class="nav-tab-item" role="presentation">
                    <a href="#tab-description" data-bs-toggle="tab" class="tf-btn-tab active" role="tab"><span class="h5 fw-medium">{{ __('Description') }}</span></a>
                </li>
                <li class="nav-tab-item" role="presentation">
                    <a href="#tab-delivery" data-bs-toggle="tab" class="tf-btn-tab" role="tab"><span class="h5 fw-medium">{{ __('Livraison & retours') }}</span></a>
                </li>
                <li class="nav-tab-item" role="presentation">
                    <a href="#tab-info" data-bs-toggle="tab" class="tf-btn-tab" role="tab"><span class="h5 fw-medium">{{ __('Informations') }}</span></a>
                </li>
                <li class="nav-tab-item" role="presentation">
                    <a href="#tab-reviews" data-bs-toggle="tab" class="tf-btn-tab" role="tab"><span class="h5 fw-medium">{{ __('Avis clients') }} ({{ $reviewCount }})</span></a>
                </li>
            </ul>
            <div class="tab-content">
                <div class="tab-pane active show" id="tab-description" role="tabpanel">
                    <h2 class="h5 desc_title mb-16">{{ __('Description du produit') }}</h2>
                    <div class="product-rich-text cl-text-2">{!! clean(langConverter($p->en_Description, $p->fr_Description)) ?: e($about) !!}</div>
                </div>
                <div class="tab-pane" id="tab-delivery" role="tabpanel">
                    <h2 class="h5 desc_title mb-16">{{ __('Livraison et retours') }}</h2>
                    <div class="product-rich-text cl-text-2">
                        {!! clean(langConverter($p->en_ShippingReturn, $p->fr_ShippingReturn)) !!}
                        <p><a href="{{ route('shipping.return') }}" class="link" title="{{ __('Livraison & retours') }}">{{ __('Consulter notre politique de livraison et de retour') }}</a></p>
                    </div>
                </div>
                <div class="tab-pane" id="tab-info" role="tabpanel">
                    <h2 class="h5 desc_title mb-16">{{ __('Informations complémentaires') }}</h2>
                    <div class="product-rich-text cl-text-2">{!! clean(langConverter($p->en_AdditionalInformation, $p->fr_AdditionalInformation)) !!}</div>
                </div>
                <div class="tab-pane" id="tab-reviews" role="tabpanel">
                    <h2 class="h5 desc_title mb-16">{{ __('Avis clients') }}</h2>
                    @forelse ($reviews as $review)
                        <article class="product-review-card">
                            <div class="comment_info">
                                <img loading="lazy" width="48" height="48"
                                    src="{{ optional($review->user)->image ? asset(AdminProfilePicture() . $review->user->image) : Avatar::create(optional($review->user)->name ?: __('Client'))->toBase64() }}"
                                    alt="{{ optional($review->user)->name ?: __('Client') }}" title="{{ optional($review->user)->name ?: __('Client') }}">
                                <div>
                                    <p class="h6 mb-0">{{ optional($review->user)->name ?: __('Client') }}@if ($review->verified_purchase) <span class="badge-verified">{{ __('Achat vérifié') }}</span>@endif</p>
                                    <p class="text-caption-01 cl-text-3 mb-0">{{ optional($review->created_at)->format('d/m/Y') }}</p>
                                </div>
                            </div>
                            <div class="star-wrap normal d-flex align-items-center mb-8" role="img" aria-label="{{ $review->rating }}/5">
                                @for ($i = 1; $i <= 5; $i++)<i class="icon icon-Star {{ $i <= $review->rating ? '' : 'opacity-25' }}"></i>@endfor
                            </div>
                            <p class="text-body-1 mb-0">{{ $review->feedback }}</p>
                        </article>
                    @empty
                        <p class="cl-text-2">{{ __('Aucun avis pour le moment.') }}</p>
                    @endforelse

                    <h3 class="h5 mt-32 mb-16">{{ __('Donner votre avis') }}</h3>
                    <p class="cl-text-2 text-caption-01">{{ __('Les avis sont relus avant publication. Le badge « Achat vérifié » est attribué aux clients ayant commandé ce produit.') }}</p>
                    @auth
                        <form class="product-review-form" action="{{ route('user.profile.review_store') }}" method="post">
                            @csrf
                            <input type="hidden" name="product_id" value="{{ $p->id }}">
                            <div>
                                <label for="reviewRating" class="fw-medium">{{ __('Note') }}</label>
                                <select id="reviewRating" name="rating" required>
                                    @for ($i = 5; $i >= 1; $i--)
                                        <option value="{{ $i }}">{{ $i }} / 5</option>
                                    @endfor
                                </select>
                            </div>
                            <div>
                                <label for="reviewText" class="fw-medium">{{ __('Votre avis') }}</label>
                                <textarea id="reviewText" name="feedback" rows="4" minlength="10" maxlength="1500" required></textarea>
                            </div>
                            <button type="submit" class="tf-btn animate-btn">{{ __('Envoyer mon avis') }}</button>
                        </form>
                    @else
                        <p class="cl-text-2">
                            <a href="{{ route('login') }}" class="link" title="{{ __('Se connecter') }}">{{ __('Connectez-vous') }}</a>
                            {{ __('pour publier un avis sur ce produit.') }}
                        </p>
                    @endauth
                </div>
            </div>
        </div>
    </section>

    @if ($realisationsAffichees->isNotEmpty())
        <section class="flat-spacing pt-0 product-realisations" id="realisations-produit" aria-labelledby="product-real-title">
            <div class="container">
                <div class="sect-heading type-2 text-center">
                    <h2 class="s-title h3" id="product-real-title">{{ __('Nos réalisations') }}</h2>
                    <p class="s-desc text-body-1 cl-text-2">{{ __('Des fabrications ADJIA qui vont de pair avec ce produit. Lancez la lecture au clic : aucune vidéo ne démarre toute seule.') }}</p>
                </div>
                <div class="video-grid product-realisations__grid">
                    @foreach ($realisationsAffichees as $v)
                        <x-front.video-card :realisation="$v" />
                    @endforeach
                </div>
                <div class="product-realisations__cta">
                    <a href="{{ route('realisations.index') }}" class="tf-btn btn-stroke">{{ __('Voir toutes nos réalisations') }}</a>
                    <a href="{{ route('contact.us') }}#contact-form" class="tf-btn animate-btn" data-quote-open data-quote-service="autre" data-quote-product="{{ $name }}">{{ __('Demander un devis') }}</a>
                </div>
            </div>
        </section>
    @endif

    @if ($similar_product->isNotEmpty())
        <section class="flat-spacing related-products">
            <div class="container">
                <div class="related-products__head">
                    <h2 class="h4 fw-medium mb-0">{{ __('Produits similaires') }}</h2>
                    @if ($catUrl)
                        <a href="{{ $catUrl }}" class="tf-btn-line-2 style-primary" title="{{ __('Voir toute la catégorie') }} {{ $catName }}">{{ __('Voir toute la catégorie') }}</a>
                    @endif
                </div>
                <div class="tf-grid-layout tf-col-2 md-col-4">
                    @foreach ($similar_product as $similar)
                        <x-front.product-card :product="$similar" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif
@endsection

@push('post_script')
    <script src="{{ asset('frontend/amerce/js/plugin/drift.min.js') }}"></script>
    <script src="{{ asset('frontend/amerce/js/plugin/photoswipe-lightbox.umd.min.js') }}"></script>
    <script src="{{ asset('frontend/amerce/js/plugin/photoswipe.umd.min.js') }}"></script>
    <script src="{{ asset('frontend/amerce/js/pages/product.js') }}" data-zoom="{{ asset('frontend/amerce/js/zoom.js') }}"></script>
    @if ($realisationsAffichees->isNotEmpty())
        <script src="{{ asset('frontend/amerce/js/pages/realisations.js') }}" defer></script>
    @endif
@endpush
