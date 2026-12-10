@extends('front.layouts.master')
@section('title', $title ?? 'Accueil')
@section('description', $description ?? '')
@section('keywords', $keywords ?? '')

@section('json_ld')
    @if ($faqItems)
        @include('front.partials.faq-jsonld', ['faqItems' => $faqItems])
    @endif
    <script type="application/ld+json">
    {!! json_encode([
        '@' . 'context' => 'https://schema.org',
        '@type' => 'WebSite',
        'name' => $allsettings['app_title'],
        'url' => url('/'),
        'potentialAction' => [
            '@type' => 'SearchAction',
            'target' => route('category.search') . '?search={search_term_string}',
            'query-input' => 'required name=search_term_string',
        ],
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}
    </script>
@endsection

@section('content')
    @php
        $cats = Category_Des_Icon();
        $pool = $products->count() ? $products : $new_arrivals;
        $signProducts = $sign_products->count() ? $sign_products->values() : $pool->values();
        $trend = $featured_products->count() ? $featured_products : $pool;
        $ph = config('atelier.photos');
        $cartOn = cartEnabled();
        $wa = app(\App\Http\Services\WhatsappOrderService::class);
        $waLink = $wa->number() ? $wa->link(__('Bonjour ADJIA, je souhaite un devis pour mon projet.')) : null;
        // Slides du haut : photos réelles de l'atelier, textes de vente ADJIA (AIDA / StoryBrand)
        $heroSlides = [
            ['equipe', __('Vos enseignes naissent dans notre atelier'), __("Découpe, assemblage, éclairage : notre équipe fabrique chaque enseigne à Abomey-Calavi. Votre commerce mérite d'être remarqué, nous lui donnons forme."), 'all.product', __('Voir nos enseignes')],
            ['lettres', __('Des lettres en acrylique qui accrochent le regard'), __("Votre nom en relief, découpé avec précision et assemblé à la main. Un rendu net et durable pour votre façade ou votre accueil."), 'contact.us', __('Demander un devis gratuit')],
            ['decoupe', __('Une enseigne lumineuse pour être vu, de jour comme de nuit'), __("Du dessin à la fabrication, nous construisons l'enseigne qui correspond à votre marque. Choisissez un modèle ou décrivez-nous votre idée."), 'all.product', __('Choisir un modèle')],
            ['pose', __("De l'idée à la pose, vous n'avez rien à gérer"), __("Vous nous confiez votre projet, nous le fabriquons et le livrons. Parlez-nous de votre besoin : le devis est gratuit."), 'contact.us', __('Parler de mon projet')],
        ];
        $stepsHow = [
            ['icon-NotePencil', __('Votre idée'), __("Décrivez votre projet par le formulaire, WhatsApp ou à l'atelier : usage, dimensions, quantité, fichier si vous en avez un.")],
            ['icon-Layout', __('Visuel et devis'), __("Nous étudions votre demande et vous envoyons un devis détaillé et gratuit sous 24 h ouvrées.")],
            ['icon-GearSix', __('Fabrication'), __("Après votre validation, votre commande est découpée, imprimée, gravée et assemblée dans notre atelier.")],
            ['icon-Truck', __('Livraison'), __("Votre commande est livrée depuis Abomey-Calavi vers Cotonou et dans tout le Bénin. Les frais sont indiqués avant validation.")],
        ];
        // Réalisations : images extraites des vidéos de l'atelier (vraies fabrications ADJIA)
        $realisations = collect(['02', '03', '05', '07', '08', '11', '12', '13'])->map(fn ($k) => config('atelier.videos.' . $k))->filter();
    @endphp

    <h1 class="visually-hidden">{{ $allsettings['app_title'] }} — {{ __('Décoration 3D personnalisée, impression, découpe laser et gravure') }}</h1>

    {{-- Slide Show : modèle « slideshow-3 » de home-garden.html, photos réelles de l'atelier --}}
    <section class="tf-slideshow slideshow-3 adjia-slideshow" aria-label="{{ __('À la une') }}">
        <div dir="ltr" class="swiper tf-swiper sw-slide-show slideshow-2 slider_effect_fade" data-auto="" data-loop="true" data-effect="fade" data-delay="4000">
            <div class="swiper-wrapper">
                @foreach ($heroSlides as $i => [$photoKey, $hTitle, $hText, $hRoute, $hCta])
                    <div class="swiper-slide">
                        <div class="slider-wrap_4">
                            <div class="sld-content">
                                <div class="sld-image-abs d-md-none">
                                    <x-front.img class="scale-item" :path="$ph[$photoKey]['path']" :alt="$ph[$photoKey]['alt']" width="640" height="853"
                                        sizes="(min-width: 768px) 1px, min(100vw, 360px)" :widths="[640, 960]" :priority="$i === 0" :lazy="$i > 0" />
                                </div>
                                <div class="content-sld_wrap text-center mx-auto">
                                    <p class="h6 text-white mb-16 fade-item fade-item-1">{{ $i === 0 ? __('Fabriqué à Abomey-Calavi') : __('Sur mesure, de la conception à la pose') }}</p>
                                    <h2 class="title_sld text-display text-white fade-item fade-item-2">{{ $hTitle }}</h2>
                                    <p class="decs_sld text-body-1 text-white fade-item fade-item-3">{{ $hText }}</p>
                                    <div class="fade-item fade-item-4 d-flex flex-wrap justify-content-center gap-8">
                                        <a href="{{ route($hRoute) }}" class="tf-btn btn-white">{{ $hCta }}</a>
                                        <button type="button" class="tf-btn btn-white-stroke" data-quote-open>{{ __('Demander un devis') }}</button>
                                    </div>
                                </div>
                            </div>
                            <div class="sld-image overflow-hidden">
                                <x-front.img class="scale-item" :path="$ph[$photoKey]['path']" :alt="$ph[$photoKey]['alt']" width="640" height="853"
                                    sizes="(min-width: 768px) min(50vw, 640px), 1px" :widths="[640, 960]" :priority="$i === 0" :lazy="$i > 0" />
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="wrap-sw-line">
                <div class="sw-line-default pst-2 tf-sw-pagination justify-content-center"></div>
            </div>
        </div>
    </section>

    {{-- Category --}}
    @if ($cats->count())
        <div class="adjia-wrap mt-10">
            <div dir="ltr" class="swiper tf-swiper" data-laptop="5" data-preview="4" data-tablet="3" data-mobile-sm="2"
                data-mobile="1" data-space="10" data-pagination="1" data-pagination-sm="2" data-pagination-md="3"
                data-pagination-lg="5">
                <div class="swiper-wrapper">
                    @foreach ($cats as $cat)
                        @php $cName = langConverter($cat->en_Category_Name, $cat->fr_Category_Name); @endphp
                        <div class="swiper-slide">
                            <div class="category-v03 hover-img4 wow fadeInUp">
                                <a href="{{ route('category.product', $cat) }}" class="cate-image img-style4" title="{{ $cName }}">
                                    <x-front.img :path="CategoryImage() . $cat->Category_Icon" :alt="$cName" width="372" height="490"
                                        sizes="(min-width: 1200px) 20vw, (min-width: 768px) 33vw, 50vw" :widths="[320, 480, 640]" />
                                </a>
                                <div class="cate-content">
                                    <a href="{{ route('category.product', $cat) }}" class="cate_name h6 fw-medium">
                                        {{ $cName }}
                                        <i class="icon icon-ArrowUpRight1"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
                <div class="sw-line-default tf-sw-pagination d-md-none mt-10"></div>
            </div>
        </div>
    @endif

    {{-- Top Trend --}}
    <section class="flat-spacing">
        <div class="container">
            <div class="sect-heading type-2 text-center wow fadeInUp">
                <h2 class="s-title">{{ __('Top tendances') }}</h2>
                <p class="s-desc text-body-1 cl-text-2">{{ __('Parcourez nos créations les plus appréciées : les coups de cœur de nos clients.') }}</p>
            </div>
            <div dir="ltr" class="swiper tf-swiper" data-preview="4" data-tablet="3" data-mobile-sm="2"
                data-mobile="2" data-space-lg="30" data-space-md="15" data-space="10" data-pagination="2"
                data-pagination-sm="2" data-pagination-md="3" data-pagination-lg="4" data-grid="2">
                <div class="swiper-wrapper">
                    @foreach ($trend as $product)
                        <div class="swiper-slide"><x-front.product-card :product="$product" /></div>
                    @endforeach
                </div>
                <div class="sw-line-default tf-sw-pagination mt-16"></div>
            </div>
        </div>
    </section>

    {{-- Bandeau devis : sobre, sans fausse urgence --}}
    <div class="banner-countdown-v01 bg-primary adjia-quote-strip">
        <div class="container-2">
            <div class="content">
                <div class="col-left">
                    <h2 class="h3 text-white mb-8">{{ __('Un projet ? Le devis est gratuit.') }}</h2>
                    <p class="text-white">{{ __("Décrivez-nous votre besoin : vous recevez une proposition détaillée sous 24 h ouvrées.") }}</p>
                </div>
                <div class="d-flex flex-wrap gap-8">
                    <a href="{{ route('contact.us') }}" class="tf-btn btn-white">{{ __('Demander un devis') }}</a>
                    @if ($waLink)
                        <a href="{{ $waLink }}" target="_blank" rel="noopener" class="tf-btn btn-whatsapp" title="{{ __('Écrire à ADJIA sur WhatsApp') }}"><i class="icon-whatsapp-brand" aria-hidden="true"></i>{{ __('WhatsApp') }}</a>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Comment ça marche --}}
    <section class="flat-spacing" aria-labelledby="how-title">
        <div class="container">
            <div class="sect-heading type-2 text-center wow fadeInUp">
                <h2 class="s-title" id="how-title">{{ __('Comment ça marche') }}</h2>
                <p class="s-desc text-body-1 cl-text-2">{{ __("De votre idée à la livraison, quatre étapes simples.") }}</p>
            </div>
            <ol class="adjia-steps">
                @foreach ($stepsHow as $n => [$sIcon, $sTitle, $sText])
                    <li class="adjia-step wow fadeInUp">
                        <span class="adjia-step-num" aria-hidden="true">{{ $n + 1 }}</span>
                        <span class="adjia-step-icon" aria-hidden="true"><i class="{{ $sIcon }}"></i></span>
                        <div class="adjia-step-body">
                            <h3 class="h5 mb-8"><span class="visually-hidden">{{ __('Étape') }} {{ $n + 1 }} : </span>{{ $sTitle }}</h3>
                            <p class="cl-text-2">{{ $sText }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- Créations phares : modèle « Plan Care » de home-garden.html (en-tête sect-heading type-2 centré + 2 cartes produit) --}}
    @php $phares = $signProducts->reject(fn ($x) => isset($bp) && $bp && $x->id === $bp->id)->take(2)->values(); @endphp
    @if ($phares->count())
        <section aria-labelledby="phares-title">
            <div class="container">
                <div class="sect-heading type-2 text-center wow fadeInUp">
                    <h2 class="s-title" id="phares-title">{{ __('Nos enseignes, fabriquées pour vous') }}</h2>
                    <p class="s-desc text-body-1 cl-text-2">{{ __('Des créations pensées pour rendre votre commerce visible, de jour comme de nuit.') }}</p>
                </div>
                <div class="row gap-x-40">
                    @foreach ($phares as $ph2)
                        @php
                            $phName = langConverter($ph2->en_Product_Name, $ph2->fr_Product_Name);
                            $phUrl = route('single.product', $ph2->en_Product_Slug);
                            $phPrice = $ph2->Discount_Price ?: $ph2->Price;
                        @endphp
                        <div class="col-lg-6">
                            <div class="plan-care-item hover-img4 ips-{{ $loop->iteration }}">
                                <a href="{{ $phUrl }}" class="img-style4" title="{{ $phName }}">
                                    <x-front.img :path="ProductImage() . $ph2->Primary_Image" :alt="$phName" width="400" height="400" sizes="(min-width: 992px) 200px, 40vw" :widths="[320, 480]" />
                                </a>
                                <div class="content">
                                    <div>
                                        <h3 class="title h5 mb-8"><a href="{{ $phUrl }}" class="link text-line-clamp-3">{{ $phName }}</a></h3>
                                        <p class="text-body-1 cl-text-2 text-line-clamp-3">{{ \Illuminate\Support\Str::limit(strip_tags((string) langConverter($ph2->en_About, $ph2->fr_About)), 140) }}</p>
                                    </div>
                                    @if ($ph2->isOnRequest())
                                        <a href="{{ $phUrl }}" class="tf-btn animate-btn small-2" title="{{ $phName }}">
                                            <span class="text-caption-01">{{ $ph2->startingPriceLabel() ?? __('Sur demande') }}</span>
                                        </a>
                                    @elseif (! $cartOn)
                                        <a href="{{ $phUrl }}" class="tf-btn animate-btn small-2" title="{{ $phName }}">
                                            <span class="text-caption-01">{{ __('Voir le produit') }} — @if ($ph2->price_from){{ __('dès') }} @endif{{ currencyConverter($phPrice) }}</span>
                                        </a>
                                    @else
                                    <button type="button" class="tf-btn animate-btn small-2 js-add-to-cart" data-id="{{ $ph2->id }}" data-redirect="{{ route('checkout') }}">
                                        <span class="text-caption-01">{{ __('Commander') }} — @if ($ph2->price_from){{ __('dès') }} @endif{{ currencyConverter($phPrice) }}</span>
                                    </button>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Vidéo de l'atelier --}}
    <section class="flat-spacing" aria-labelledby="atelier-title">
        <div class="container">
            <div class="row align-items-center gy-4">
                <div class="col-lg-6 wow fadeInUp">
                    <p class="text-caption-01 fw-semibold cl-text-3 text-uppercase mb-8">{{ __("L'atelier ADJIA") }}</p>
                    <h2 class="s-title mb-16" id="atelier-title">{{ __('Voyez nos créations prendre forme') }}</h2>
                    <p class="text-body-1 cl-text-2 mb-16">{{ __("Chaque enseigne, chaque trophée, chaque plaque est fabriqué dans notre atelier d'Abomey-Calavi. Lancez la vidéo pour découvrir une réalisation de près.") }}</p>
                    <ul class="adjia-checks mb-24">
                        <li>{{ __('Découpe laser CO2 et CNC') }}</li>
                        <li>{{ __('Impression grand format, 3D et UV') }}</li>
                        <li>{{ __('Gravure, marquage et assemblage à la main') }}</li>
                    </ul>
                    <div class="d-flex flex-wrap gap-12">
                        <a href="{{ route('contact.us') }}" class="tf-btn animate-btn">{{ __('Demander un devis') }}</a>
                        <a href="{{ route('about.us') }}" class="tf-btn btn-stroke">{{ __("Découvrir l'atelier") }}</a>
                    </div>
                </div>
                <div class="col-lg-5 offset-lg-1 wow fadeInUp">
                    @include('front.partials.atelier-video', ['key' => '04'])
                </div>
            </div>
        </div>
    </section>

    {{-- Collection --}}
    <section class="flat-spacing">
        <div class="container">
            <div class="tf-grid-layout md-col-2 xl-col-3 xl-gap-20">
                <div class="banner-image-text type-abs style-4">
                    <a href="{{ route('contact.us') }}" class="bn-image img-style" title="{{ __('Demander un devis') }}">
                        <x-front.img path="uploaded_files/atelier/videos/posters/atelier-adjia-realisation-04.jpg" :alt="config('atelier.videos.04.description')" width="450" height="608" sizes="(min-width: 768px) 25vw, 100vw" :widths="[320, 480, 640]" />
                    </a>
                    <div class="bn-content wow fadeInUp">
                        <a href="{{ route('contact.us') }}" class="title h3 fw-medium text-white link">{{ __('Votre projet') }} <br class="d-none d-sm-block">{{ __('sur mesure') }}</a>
                        <p class="desc cl-text-3 mb-28">{{ __('Laser, CNC, gravure & impression') }}</p>
                        <a href="{{ route('contact.us') }}" class="btn-action tf-btn btn-white small">{{ __('Demander un devis') }}</a>
                    </div>
                </div>
                @php $boxes = $cats->slice(0, 4)->values(); @endphp
                @foreach ([[0, 2], [2, 4]] as $gi => $range)
                    <div class="tf-grid-layout gap-20 {{ $gi ? 'md-col-2 xl-col-1 xl-wd-full' : '' }}">
                        @foreach ($boxes->slice($range[0], 2) as $bc)
                            @php $bName = langConverter($bc->en_Category_Name, $bc->fr_Category_Name); @endphp
                            <div class="box-image_v03 hover-img4">
                                <a href="{{ route('category.product', $bc) }}" class="box-image_img img-style4" title="{{ $bName }}">
                                    <x-front.img :path="CategoryImage() . $bc->Category_Icon" :alt="$bName" width="450" height="294" sizes="(min-width: 768px) 25vw, 50vw" :widths="[320, 480, 640]" />
                                </a>
                                <div class="box-image_content">
                                    <a href="{{ route('category.product', $bc) }}" class="title h6 fw-medium link">{{ $bName }} <i class="icon icon-ArrowUpRight"></i></a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Tab product --}}
    @php
        $tabs = [
            ['id' => 'hot', 'label' => __('Tendance'), 'items' => $tab_trend],
            ['id' => 'seller', 'label' => __('Coups de cœur'), 'items' => $tab_hearts],
            ['id' => 'arrival', 'label' => __('Nouveautés'), 'items' => $tab_new],
        ];
    @endphp
    <section class="flat-spacing pt-0 flat-animate-tab">
        <div class="container">
            <div class="sect-heading type-2 wow fadeInUp">
                <ul class="tab-btn-wrap-v1 style-2 justify-content-sm-center" role="tablist">
                    @foreach ($tabs as $tab)
                        <li class="nav-tab-item" role="presentation">
                            <a href="#{{ $tab['id'] }}" data-bs-toggle="tab" class="tf-btn-tab {{ $loop->first ? 'active' : '' }}" role="tab"><span class="h3 fw-medium">{{ $tab['label'] }}</span></a>
                        </li>
                    @endforeach
                </ul>
            </div>
            <div class="tab-content">
                @foreach ($tabs as $tab)
                    <div class="tab-pane {{ $loop->first ? 'active show' : '' }}" id="{{ $tab['id'] }}" role="tabpanel">
                        <div dir="ltr" class="swiper tf-swiper" data-preview="4" data-tablet="3" data-mobile-sm="2"
                            data-mobile="2" data-space-lg="30" data-space-md="15" data-space="10" data-pagination="2"
                            data-pagination-sm="2" data-pagination-md="3" data-pagination-lg="4">
                            <div class="swiper-wrapper">
                                @foreach ($tab['items'] as $product)
                                    <div class="swiper-slide"><x-front.product-card :product="$product" /></div>
                                @endforeach
                            </div>
                            <div class="sw-line-default tf-sw-pagination mt-16"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Produit vedette : modèle « banner-product-single style-6 » de home-garden.html --}}
    @php
        // Produit vedette : un produit au prix connu, car il se commande directement depuis ce bloc.
        $achetables = $trend->reject(fn ($x) => $x->isOnRequest());
        $bp = $achetables->first(fn ($x) => $x->Image3 && $x->Status == 1) ?: $achetables->first();
        if ($bp) {
            $bpName = langConverter($bp->en_Product_Name, $bp->fr_Product_Name);
            $bpFiles = array_values(array_filter([$bp->Primary_Image, $bp->Image2, $bp->Image3, $bp->Image4, $bp->Image5]));
            $bpUrl = route('single.product', $bp->en_Product_Slug);
            $bpCat = $bp->category ? langConverter($bp->category->en_Category_Name, $bp->category->fr_Category_Name) : null;
            $bpPrice = $bp->Discount_Price ?: $bp->Price;
            $bpReviews = \App\Models\ProductReview::approved()->where('product_id', $bp->id);
            $bpCount = (clone $bpReviews)->count();
            $bpAvg = $bpCount ? (int) round((clone $bpReviews)->avg('rating')) : 0;
            $bpWa = $wa->number() ? $wa->link(__('Bonjour ADJIA, je souhaite commander') . ' « ' . $bpName . ' » : ' . $bpUrl) : null;
        }
    @endphp
    @if ($bp)
        <section class="banner-product-single style-6 section-image-zoom flat-spacing-8" aria-labelledby="bp-title">
            <div class="container">
                <div class="row">
                    <div class="col-lg-7">
                        <div class="tf-product-media-wrap sticky-top">
                            <div class="product-thumbs-slider style-row row_left">
                                <div class="flat-wrap-media-product">
                                    <div dir="ltr" class="swiper tf-product-media-main" id="gallery-swiper-started" data-spacing="0">
                                        <div class="swiper-wrapper">
                                            @foreach ($bpFiles as $k => $f)
                                                <div class="swiper-slide">
                                                    <a href="{{ asset(ProductImage() . $f) }}" target="_blank" rel="noopener" class="item" data-pswp-width="900" data-pswp-height="900" title="{{ $bpName }}">
                                                        <x-front.img class="tf-image-zoom" :path="ProductImage() . $f" :alt="$bpName . ' — vue ' . ($k + 1)" width="700" height="700"
                                                            sizes="(min-width: 992px) 45vw, 100vw" :widths="[480, 640, 960]" data-zoom="{{ asset(ProductImage() . $f) }}" />
                                                    </a>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                                <div dir="ltr" class="swiper tf-product-media-thumbs other-image-zoom" data-direction="vertical" data-preview="5">
                                    <div class="swiper-wrapper">
                                        @foreach ($bpFiles as $k => $f)
                                            <div class="swiper-slide">
                                                <div class="item">
                                                    <x-front.img :path="ProductImage() . $f" :alt="$bpName . ' — miniature ' . ($k + 1)" width="80" height="80" sizes="80px" :widths="[160]" />
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-5">
                        <div class="tf-product-info-wrap position-relative mt-lg-0">
                            <div class="tf-zoom-main sticky-top"></div>
                            <div class="tf-product-info-list other-image-zoom">
                                <div class="tf-product-info-heading">
                                    <p class="text-primary fw-semibold text-uppercase text-caption-01 mb-4">{{ __('Produit à la une') }}</p>
                                    @if ($bpCat)<p class="product-infor-cate text-caption-01 mb-4">{{ $bpCat }}</p>@endif
                                    <h2 class="product-infor-name h3 mb-12" id="bp-title">{{ $bpName }}</h2>
                                    <div class="product-infor-meta mb-20">
                                        @if ($bpCount)
                                            <div class="meta_rate">
                                                <div class="star-wrap normal d-flex align-items-center" role="img" aria-label="{{ $bpAvg }}/5">
                                                    @for ($i = 1; $i <= 5; $i++)<i class="icon icon-Star {{ $i <= $bpAvg ? '' : 'opacity-25' }}"></i>@endfor
                                                </div>
                                                <span class="text-caption-01 cl-text-2">({{ $bpCount }} {{ __('avis') }})</span>
                                            </div>
                                            <div class="br-line type-vertical"></div>
                                        @endif
                                        <div class="meta_prd_code text-caption-01">
                                            <span class="cl-text-2">{{ __('Réf.') }}</span> <span>ADJ-{{ $bp->id }}</span>
                                        </div>
                                    </div>
                                    <div class="product-infor-price mb-12">
                                        <h3 class="price-on-sale h4">@if ($bp->price_from)<span class="text-caption-01 cl-text-2 fw-normal">{{ __('À partir de') }} </span>@endif{{ currencyConverter($bpPrice) }}</h3>
                                    </div>
                                    <p class="product-infor-desc cl-text-2 mb-12">{{ \Illuminate\Support\Str::limit(strip_tags((string) langConverter($bp->en_About, $bp->fr_About)), 200) }}</p>
                                </div>
                                <div class="br-line"></div>
                                <div class="single-choose-option d-grid gap-20">
                                    <div class="tf-product-variant mb-4">
                                        <div class="tf-product-total-quantity">
                                            <p>{{ __('Quantité :') }}</p>
                                            @if ($cartOn)
                                            <div class="group-action">
                                                <div class="wg-quantity">
                                                    <button type="button" class="btn-quantity btn-decrease" aria-label="{{ __('Diminuer la quantité') }}"><i class="icon icon-minus"></i></button>
                                                    <input class="quantity-product" id="bpQty" type="text" inputmode="numeric" name="quantity" value="1" aria-label="{{ __('Quantité') }}">
                                                    <button type="button" class="btn-quantity btn-increase" aria-label="{{ __('Augmenter la quantité') }}"><i class="icon icon-plus"></i></button>
                                                </div>
                                                <button type="button" class="btn-action-price js-add-to-cart tf-btn type-xl animate-btn w-100" data-id="{{ $bp->id }}" data-qty-input="#bpQty">{{ __('Ajouter au panier') }}</button>
                                            </div>
                                            @endif
                                            <div class="product-order-row">
                                                @if ($cartOn)
                                                <button type="button" class="js-add-to-cart tf-btn type-xl btn-primary animate-btn" data-id="{{ $bp->id }}" data-qty-input="#bpQty" data-redirect="{{ route('checkout') }}">{{ __('Commander') }}</button>
                                                @endif
                                                @if ($bpWa)
                                                    <a href="{{ $bpWa }}" target="_blank" rel="noopener" class="tf-btn type-xl btn-whatsapp" title="{{ __('Commander via WhatsApp') }}"><i class="icon-whatsapp-brand" aria-hidden="true"></i>{{ __('Commander via WhatsApp') }}</a>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                    <div class="tf-product-extra-link mb-8">
                                        <a href="#" class="product-extra-icon link fw-medium js-compare" data-id="{{ $bp->id }}"><i class="icon icon-ArrowsLeftRight"></i>{{ __('Comparer') }}</a>
                                        <a href="#" class="product-extra-icon link fw-medium js-wishlist" data-id="{{ $bp->id }}"><i class="icon icon-heart"></i>{{ __('Ajouter aux favoris') }}</a>
                                        <a href="{{ $bpUrl }}" class="product-extra-icon link fw-medium" title="{{ $bpName }}"><i class="icon icon-Eye"></i>{{ __('Voir la fiche complète') }}</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    @endif

    {{-- Nos réalisations : galerie + lightbox PhotoSwipe --}}
    <section class="flat-spacing pt-0" aria-labelledby="real-title">
        <div class="container">
            <div class="sect-heading type-2 text-center wow fadeInUp">
                <h2 class="s-title" id="real-title">{{ __('Nos réalisations') }}</h2>
                <p class="s-desc text-body-1 cl-text-2">{{ __("Des fabrications réelles sorties de l'atelier. Cliquez sur une image pour l'agrandir.") }}</p>
            </div>
            <ul class="adjia-gallery js-lightbox">
                @foreach ($realisations as $r)
                    <li>
                        <a href="{{ asset($r['poster']) }}" data-pswp-width="{{ $r['width'] }}" data-pswp-height="{{ $r['height'] }}" title="{{ $r['label'] }}" aria-label="{{ __('Agrandir : :label', ['label' => $r['label']]) }}">
                            <x-front.img :path="$r['poster']" :alt="$r['description']" width="{{ $r['width'] }}" height="{{ $r['height'] }}" sizes="(min-width: 992px) 23vw, 48vw" :widths="[320, 480]" />
                            <span class="adjia-gallery-cap" aria-hidden="true">{{ $r['label'] }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>

    {{-- Ils nous ont fait confiance : clients dont le nom est renseigné sur une réalisation (administration > Réalisations) --}}
    @if ($clients->isNotEmpty())
        <section class="flat-spacing pt-0" aria-labelledby="clients-title">
            <div class="container">
                <div class="sect-heading type-2 text-center wow fadeInUp">
                    <h2 class="s-title" id="clients-title">{{ __('Ils nous ont fait confiance') }}</h2>
                    <p class="s-desc text-body-1 cl-text-2">{{ __('Enseignes, plaques et trophées fabriqués pour des entreprises, des commerces et des organisateurs d’événements.') }}</p>
                </div>
                <ul class="adjia-clients">
                    @foreach ($clients as $c)
                        <li>
                            <a href="{{ route('realisations.index') }}#temoignages" class="adjia-client" title="{{ __('Voir la réalisation pour :c', ['c' => $c->client_nom]) }}">
                                <span class="adjia-client-img">
                                    <x-front.img :path="$c->affiche" :alt="__('Réalisation ADJIA pour :c', ['c' => $c->client_nom])" width="450" height="800" sizes="(min-width: 1200px) 15vw, (min-width: 768px) 25vw, 45vw" :widths="[320, 480]" />
                                </span>
                                <strong class="adjia-client-name">{{ $c->client_nom }}</strong>
                                <span class="adjia-client-cat cl-text-2">{{ $c->libelleCategorie() }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
                <p class="adjia-clients-more"><a href="{{ route('realisations.index') }}#temoignages" class="tf-btn btn-stroke">{{ __('Voir toutes nos réalisations') }}</a></p>
            </div>
        </section>
    @endif

    {{-- Bandeau « de l'idée à la pose » : visuels ADJIA, sans fausse promotion --}}
    <div class="banner-countdown-v02">
        <div class="banner-image">
            <x-front.img path="uploaded_files/atelier/videos/posters/atelier-adjia-realisation-10.jpg" :alt="config('atelier.videos.10.description')" width="464" height="832" sizes="(min-width: 1200px) 30vw, 100vw" :widths="[320, 480]" />
        </div>
        <div class="banner-content text-center flat-spacing">
            <p class="sub h5 text-white wow fadeInUp">{{ __('Fabriqué à Abomey-Calavi') }}</p>
            <h2 class="title h2 text-white letter-space-4 wow fadeInUp">{{ __("De l'idée à la pose,") }} <br>{{ __('nous nous occupons de tout.') }}</h2>
            <p class="text-white mb-24 wow fadeInUp">{{ __('Devis gratuit sous 24 h ouvrées.') }}</p>
            <div class="wow fadeInUp"><a href="{{ route('contact.us') }}" class="tf-btn btn-white">{{ __('Demander un devis gratuit') }}</a></div>
        </div>
        <div class="banner-image">
            <x-front.img path="uploaded_files/atelier/videos/posters/atelier-adjia-realisation-06.jpg" :alt="config('atelier.videos.06.description')" width="464" height="832" sizes="(min-width: 1200px) 30vw, 100vw" :widths="[320, 480]" />
        </div>
    </div>

    {{-- Testimonial --}}
    @if ($testimonial->count())
        <section class="flat-spacing pb-0">
            <div class="container">
                <div class="sect-heading type-2 text-center wow fadeInUp">
                    <h2 class="s-title">{{ __('Ce que disent nos clients') }}</h2>
                    <p class="s-desc text-body-1 cl-text-2">{{ __('Nos clients adorent nos créations, et nous mettons tout en œuvre pour les ravir.') }}</p>
                </div>
                <div class="tf-btn-swiper-main pst-nav-action">
                    <div dir="ltr" class="swiper tf-swiper" data-preview="2" data-tablet="2" data-mobile-sm="1"
                        data-mobile="1" data-space-lg="60" data-space-md="30" data-space="15" data-pagination="1"
                        data-pagination-sm="2" data-pagination-md="2" data-pagination-lg="2">
                        <div class="swiper-wrapper">
                            @foreach ($testimonial as $t)
                                @php $tp = $pool->get($loop->index % max(1, $pool->count())); @endphp
                                <div class="swiper-slide">
                                    <div class="testimonial-v01 style-1 type-2 wow fadeInUp">
                                        <div class="tes-image">
                                            <img loading="lazy" width="285" height="380" src="{{ asset(TestimonialImage() . $t->Image) }}" alt="{{ $t->Name }}" title="{{ $t->Name }}">
                                        </div>
                                        <div class="tes-content">
                                            <div class="star-wrap d-flex align-items-center" role="img" aria-label="{{ (int) $t->star }}/5">
                                                @for ($i = 1; $i <= 5; $i++)<i class="icon icon-Star fs-24 {{ $i <= (int) $t->star ? '' : 'opacity-25' }}"></i>@endfor
                                            </div>
                                            <p class="tes_text text-body-1 flex-unset">“{{ langConverter($t->en_Description, $t->fr_Description) }}”</p>
                                            <div class="tes_author mb-xl-auto">
                                                <p class="author-name h6">{{ $t->Name }}</p>
                                                <div class="br-line"></div>
                                                <div class="author-verified">
                                                    <i class="icon icon-CheckCircle1"></i>
                                                    <span class="cl-text-2">{{ __('Client vérifié') }}</span>
                                                </div>
                                            </div>
                                            @if ($tp)
                                                @php $tpName = langConverter($tp->en_Product_Name, $tp->fr_Product_Name); @endphp
                                                <div class="tes_product">
                                                    <div class="product-image flex-shrink-0">
                                                        <img class="aspect-ratio-1 object-fit-cover" loading="lazy" width="88" height="88" src="{{ asset(ProductImage() . $tp->Primary_Image) }}" alt="{{ $tpName }}" title="{{ $tpName }}">
                                                    </div>
                                                    <div class="product-infor">
                                                        <a href="{{ route('single.product', $tp->en_Product_Slug) }}" class="link fw-medium lh-24 text-line-clamp-2">{{ $tpName }}</a>
                                                        <p class="prd_price fw-semibold text-primary">{{ currencyConverter($tp->Discount_Price ?: $tp->Price) }}</p>
                                                    </div>
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        <div class="sw-line-default tf-sw-pagination mt-16"></div>
                    </div>
                </div>
            </div>
        </section>
    @endif

    {{-- Avis publiés (modérés) : section masquée tant qu'il n'y en a pas --}}
    @if ($reviews->count())
        <section class="flat-spacing pb-0" aria-labelledby="reviews-title">
            <div class="container">
                <div class="sect-heading type-2 text-center wow fadeInUp">
                    <h2 class="s-title" id="reviews-title">{{ __('Avis de nos clients') }}</h2>
                </div>
                <ul class="adjia-reviews">
                    @foreach ($reviews as $rv)
                        @php $rvName = langConverter($rv->product->en_Product_Name, $rv->product->fr_Product_Name); @endphp
                        <li class="adjia-review">
                            <p class="stars" role="img" aria-label="{{ $rv->rating }}/5">{{ str_repeat('★', $rv->rating) }}<span class="opacity-25">{{ str_repeat('★', 5 - $rv->rating) }}</span></p>
                            <p class="text-body-1">“{{ $rv->feedback }}”</p>
                            <p class="text-caption-01 cl-text-2">
                                {{ \Illuminate\Support\Str::before(trim((string) optional($rv->user)->name), ' ') ?: __('Client') }}
                                @if ($rv->verified_purchase) · {{ __('Achat vérifié') }} @endif
                                · <a href="{{ route('single.product', $rv->product->en_Product_Slug) }}" class="link-underline link">{{ $rvName }}</a>
                            </p>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    {{-- Box Icon --}}
    <div class="flat-spacing">
        <div class="container">
            <div class="position-relative flat-spacing pb-0">
                <div class="br-line fake-class top-0"></div>
                <div dir="ltr" class="swiper tf-swiper" data-preview="4" data-tablet="3" data-mobile-sm="2"
                    data-mobile="1" data-space-lg="30" data-space-md="20" data-space="10" data-pagination="1"
                    data-pagination-sm="2" data-pagination-md="3" data-pagination-lg="4">
                    <div class="swiper-wrapper">
                        @foreach ([['icon-Layout', 'Impression 3D & UV', 'Grand format, durable et haute définition.'], ['icon-Package', 'Fabrication à la demande', 'Chaque pièce est produite pour vous.'], ['icon-Headset', 'Accompagnement & devis', 'Une équipe à votre écoute, du dessin à la livraison.'], ['icon-SealPercent', 'Remises sur volumes', 'Des tarifs dégressifs pour vos séries.']] as $bi)
                            <div class="swiper-slide">
                                <div class="box-icon_V01 style-2 wow fadeInLeft">
                                    <span class="icon"><i class="{{ $bi[0] }}"></i></span>
                                    <div class="content">
                                        <h3 class="title h5">{{ __($bi[1]) }}</h3>
                                        <p class="text cl-text-2">{{ __($bi[2]) }}</p>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <div class="sw-line-default style-2 tf-sw-pagination"></div>
                </div>
            </div>
        </div>
    </div>

    {{-- FAQ (table faqs) --}}
    @if ($faqItems)
        <section class="flat-spacing" aria-labelledby="faq-home-title">
            <div class="container">
                <div class="row gy-4">
                    <div class="col-lg-4">
                      <div class="adjia-faq-aside">
                        <h2 class="s-title mb-16" id="faq-home-title">{{ __('Questions fréquentes') }}</h2>
                        <p class="text-body-1 cl-text-2 mb-24">{{ __("Délais, fichiers, paiement, livraison : l'essentiel avant de lancer votre projet.") }}</p>
                        <a href="{{ route('faq') }}" class="tf-btn btn-stroke">{{ __('Toutes les réponses') }}</a>
                      </div>
                    </div>
                    <div class="col-lg-8">
                        @include('front.partials.faq-accordion', ['faqItems' => $faqItems, 'faqId' => 'faq-home'])
                    </div>
                </div>
            </div>
        </section>
    @endif

    {{-- Bandeau Formation --}}
    <section class="adjia-band adjia-band-formation" aria-labelledby="formation-band-title">
        <div class="container">
            <div class="adjia-band-inner">
                <div class="adjia-band-text">
                    <h2 class="h3 text-white mb-8" id="formation-band-title">{{ __("Apprenez les métiers de l'atelier") }}</h2>
                    <p class="text-white">{{ __("Découpe laser, impression UV, CNC, enseignes, personnalisation d'objets : des formations pratiques dans notre atelier d'Abomey-Calavi.") }}</p>
                </div>
                <a href="{{ route('formations.index') }}" class="tf-btn btn-white">{{ __('Découvrir les formations') }}</a>
            </div>
        </div>
    </section>

    {{-- Bandeau WhatsApp --}}
    @if ($waLink)
        <section class="flat-spacing" aria-labelledby="wa-band-title">
            <div class="container">
                <div class="cs-cta cs-cta-lg text-center">
                    <h2 class="h3 mb-8" id="wa-band-title">{{ __('Une question ? Écrivez-nous sur WhatsApp') }}</h2>
                    <p class="cl-text-2 mb-24">{{ __('Envoyez votre idée, une photo ou vos dimensions : nous vous répondons avec un devis.') }}</p>
                    <a href="{{ $waLink }}" target="_blank" rel="noopener" class="tf-btn btn-whatsapp" title="{{ __('Écrire à ADJIA sur WhatsApp') }}"><i class="icon-whatsapp-brand" aria-hidden="true"></i>{{ __('Discuter sur WhatsApp') }}</a>
                </div>
            </div>
        </section>
    @endif
@endsection

{{-- Image principale (LCP) : téléchargée dès l'analyse du HTML, en parallèle des feuilles de style ; une version par taille d'écran. --}}
@push('head_preload')
    @php $lcp = $ph[$heroSlides[0][0]]['path']; @endphp
    <link rel="preload" as="image" fetchpriority="high" media="(max-width: 767.98px)" href="{{ \App\Support\ResponsiveImage::url($lcp, 640) }}" imagesrcset="{{ \App\Support\ResponsiveImage::srcset($lcp, [640, 960]) }}" imagesizes="min(100vw, 360px)">
    <link rel="preload" as="image" fetchpriority="high" media="(min-width: 768px)" href="{{ \App\Support\ResponsiveImage::url($lcp, 640) }}" imagesrcset="{{ \App\Support\ResponsiveImage::srcset($lcp, [640, 960]) }}" imagesizes="min(50vw, 640px)">
@endpush

{{-- Feuilles utiles seulement plus bas dans la page (zoom du produit à la une, cartes produit) : chargées sans bloquer l'affichage. --}}
@push('head_css')
    <link rel="stylesheet" href="{{ asset('frontend/amerce/css/drift-basic.min.css') }}" media="print" onload="this.media='all'">
    <link rel="stylesheet" href="{{ asset('frontend/amerce/css/pages/shop.css') }}" media="print" onload="this.media='all'">
    <noscript>
        <link rel="stylesheet" href="{{ asset('frontend/amerce/css/drift-basic.min.css') }}">
        <link rel="stylesheet" href="{{ asset('frontend/amerce/css/pages/shop.css') }}">
    </noscript>
@endpush

@push('post_script')
    <script src="{{ asset('frontend/amerce/js/plugin/drift.min.js') }}" defer></script>
    <script src="{{ asset('frontend/amerce/js/pages/product.js') }}" data-zoom="{{ asset('frontend/amerce/js/zoom.js') }}" defer></script>
    <script src="{{ asset('frontend/amerce/js/pages/lightbox.js') }}" defer data-css="{{ asset('frontend/amerce/css/photoswipe.css') }}"
        data-lightbox="{{ asset('frontend/amerce/js/plugin/photoswipe-lightbox.umd.min.js') }}" data-pswp="{{ asset('frontend/amerce/js/plugin/photoswipe.umd.min.js') }}"></script>
@endpush
