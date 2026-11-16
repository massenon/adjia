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
        '@context' => 'https://schema.org',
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
        $lookbook = [
            ['sac1', [[0, 33, 60, 'dropend'], [1, 46, 82, 'dropstart']]],
            ['sac2', [[2, 30, 55, 'dropend'], [3, 37, 84, 'dropstart']]],
        ];
    @endphp

    <h1 class="visually-hidden">{{ $allsettings['app_title'] }} — {{ __('Décoration 3D personnalisée, impression, découpe laser et gravure') }}</h1>

    {{-- Slide Show : photos réelles de l'atelier --}}
    <div class="themesFlat adjia-wrap adjia-hero">
        <div dir="ltr" class="swiper tf-swiper slider_effect_fade-md" data-preview="2" data-tablet="2"
            data-mobile-sm="1" data-mobile="1" data-space="0" data-pagination="1" data-pagination-sm="1"
            data-pagination-md="2" data-pagination-lg="2">
            <div class="swiper-wrapper">
                @foreach ($heroSlides as $i => [$photoKey, $hTitle, $hText, $hRoute, $hCta])
                    <div class="swiper-slide">
                        <div class="banner-image-text type-abs style-3 overflow-hidden adjia-hero-slide">
                            <a href="{{ route($hRoute) }}" class="bn-image" title="{{ $hTitle }}" tabindex="-1" aria-hidden="true">
                                <x-front.img :path="$ph[$photoKey]['path']" :alt="$ph[$photoKey]['alt']" width="960" height="1000"
                                    sizes="(min-width: 768px) 50vw, 100vw" :widths="[640, 960]" :priority="$i === 0" :lazy="$i > 1" />
                            </a>
                            <div class="bn-content">
                                <div class="d-grid">
                                    <div class="fade-item fade-item-1">
                                        <a href="{{ route($hRoute) }}" class="title h2 fw-medium text-white link">{{ $hTitle }}</a>
                                    </div>
                                    <p class="desc text-white text-body-1 fade-item fade-item-2">{{ $hText }}</p>
                                </div>
                                <div class="fade-item fade-item-3 d-flex flex-wrap gap-8">
                                    <a href="{{ route($hRoute) }}" class="btn-action tf-btn btn-white">{{ $hCta }}</a>
                                    @if ($hRoute === 'all.product')
                                        <a href="{{ route('contact.us') }}" class="tf-btn btn-white-stroke">{{ __('Demander un devis') }}</a>
                                    @else
                                        <a href="{{ route('all.product') }}" class="tf-btn btn-white-stroke">{{ __('Voir la boutique') }}</a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="sw-line-default style-2 tf-sw-pagination d-md-none mt-10"></div>
        </div>
    </div>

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

    {{-- Lookbook : réalisations de l'atelier, pastilles vers de vrais produits --}}
    <div class="themesFlat adjia-wrap adjia-lookbook">
        <div dir="ltr" class="swiper tf-swiper" data-preview="2" data-tablet="1" data-mobile-sm="1" data-mobile="1"
            data-space="0" data-pagination="1" data-pagination-sm="1" data-pagination-md="2" data-pagination-lg="2">
            <div class="swiper-wrapper">
                @foreach ($lookbook as [$lookKey, $pins])
                    <div class="swiper-slide">
                        <div class="banner-lookbook wrap-lookbook_hover">
                            <x-front.img class="img-banner" :path="$ph[$lookKey]['path']" :alt="$ph[$lookKey]['alt']" width="960" height="1280" sizes="(min-width: 768px) 50vw, 100vw" :widths="[640, 960]" />
                            @foreach ($pins as [$pi, $top, $left, $drop])
                                @php $lp = $signProducts->get($pi); @endphp
                                @if ($lp)
                                    @php $lpName = langConverter($lp->en_Product_Name, $lp->fr_Product_Name); @endphp
                                    <div class="lookbook-item" style="top: {{ $top }}%; left: {{ $left }}%">
                                        <div class="dropdown dropup-center dropdown-custom {{ $drop }}">
                                            <button type="button" class="tf-pin-btn bundle-pin-item" data-bs-toggle="dropdown" aria-expanded="false" aria-label="{{ __('Voir :name', ['name' => $lpName]) }}" title="{{ $lpName }}"><span></span></button>
                                            <div class="dropdown-menu">
                                                <div class="lookbook-product">
                                                    <a href="{{ route('single.product', $lp->en_Product_Slug) }}" class="image" title="{{ $lpName }}">
                                                        <x-front.img :path="ProductImage() . $lp->Primary_Image" :alt="$lpName" width="88" height="88" sizes="88px" :widths="[160]" />
                                                    </a>
                                                    <div class="content">
                                                        <a href="{{ route('single.product', $lp->en_Product_Slug) }}" class="name-prd link fw-medium lh-24 text-line-clamp-2">{{ $lpName }}</a>
                                                        <div class="price-wrap">
                                                            <span class="price-new text-primary fw-semibold">{{ currencyConverter($lp->Discount_Price ?: $lp->Price) }}</span>
                                                            @if ($lp->Discount_Price && $lp->Discount_Price < $lp->Price)
                                                                <span class="price-old text-caption-01 cl-text-3">{{ currencyConverter($lp->Price) }}</span>
                                                            @endif
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="sw-line-default style-2 tf-sw-pagination"></div>
        </div>
    </div>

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

@push('post_script')
    <script src="{{ asset('frontend/amerce/js/pages/lightbox.js') }}" defer data-css="{{ asset('frontend/amerce/css/photoswipe.css') }}"
        data-lightbox="{{ asset('frontend/amerce/js/plugin/photoswipe-lightbox.umd.min.js') }}" data-pswp="{{ asset('frontend/amerce/js/plugin/photoswipe.umd.min.js') }}"></script>
@endpush
