@extends('front.layouts.master')
@section('title', $title ?? 'Accueil')
@section('description', $description ?? '')
@section('keywords', $keywords ?? '')

@section('json_ld')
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
        $lookProducts = $pool->take(4)->values();
        $monthEnd = max(60, now()->diffInSeconds(now()->endOfMonth()));
        $trend = $featured_products->count() ? $featured_products : $pool;
    @endphp

    <h1 class="visually-hidden">{{ $allsettings['app_title'] }} — {{ __('Décoration 3D personnalisée, impression, découpe laser et gravure') }}</h1>

    {{-- Slide Show --}}
    <div class="themesFlat">
        <div dir="ltr" class="swiper tf-swiper slider_effect_fade-md" data-preview="2" data-tablet="2"
            data-mobile-sm="1" data-mobile="1" data-space="0" data-pagination="1" data-pagination-sm="1"
            data-pagination-md="2" data-pagination-lg="2">
            <div class="swiper-wrapper">
                @foreach ($sliders as $i => $slider)
                    @php $sTitle = langConverter($slider->en_Title, $slider->fr_Title); @endphp
                    <div class="swiper-slide">
                        <div class="banner-image-text type-abs style-3 overflow-hidden">
                            <a href="{{ route('all.product') }}" class="bn-image" title="{{ $sTitle }}">
                                <x-front.img :path="SliderImage() . $slider->Background_Image" :alt="$sTitle" width="960" height="760"
                                    sizes="(min-width: 768px) 50vw, 100vw" :widths="[640, 960, 1280]" :priority="$i === 0" :lazy="$i > 1" />
                            </a>
                            <div class="bn-content">
                                <div class="d-grid">
                                    <div class="fade-item fade-item-1">
                                        <a href="{{ route('all.product') }}" class="title h2 fw-medium text-white link">{{ $sTitle }}</a>
                                    </div>
                                    <p class="desc text-white text-body-1 fade-item fade-item-2">{{ langConverter($slider->en_Description, $slider->fr_Description) }}</p>
                                </div>
                                <div class="fade-item fade-item-3">
                                    <a href="{{ route('all.product') }}" class="btn-action tf-btn btn-white">{{ langConverter($slider->en_Button_Text, $slider->fr_Button_Text) }}</a>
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
        <div class="mt-10 px-10">
            <div dir="ltr" class="swiper tf-swiper" data-laptop="5" data-preview="4" data-tablet="3" data-mobile-sm="2"
                data-mobile="1" data-space="10" data-pagination="1" data-pagination-sm="2" data-pagination-md="3"
                data-pagination-lg="5">
                <div class="swiper-wrapper">
                    @foreach ($cats as $cat)
                        @php $cName = langConverter($cat->en_Category_Name, $cat->fr_Category_Name); @endphp
                        <div class="swiper-slide">
                            <div class="category-v03 hover-img4 wow fadeInUp">
                                <a href="{{ route('category.product', $cat->id) }}" class="cate-image img-style4" title="{{ $cName }}">
                                    <x-front.img :path="CategoryImage() . $cat->Category_Icon" :alt="$cName" width="372" height="490"
                                        sizes="(min-width: 1200px) 20vw, (min-width: 768px) 33vw, 50vw" :widths="[320, 480, 640]" />
                                </a>
                                <div class="cate-content">
                                    <a href="{{ route('category.product', $cat->id) }}" class="cate_name h6 fw-medium">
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

    {{-- Banner Countdown --}}
    <div class="banner-countdown-v01 bg-primary">
        <div class="container-2">
            <div class="content">
                <div class="col-left">
                    <h2 class="h3 text-white mb-8">{{ __('Dépêchez-vous : offres en cours !') }}</h2>
                    <p class="text-white">{{ __("Jusqu'à -50 % sur une sélection de créations. À saisir avant la fin du mois.") }}</p>
                </div>
                <div class="countdown-v01 text-white">
                    <div class="js-countdown cd-has-zero cd-custom" data-timer="{{ $monthEnd }}" data-labels="Jours,Heures,Min,Sec"></div>
                </div>
                <a href="{{ route('all.product') }}" class="tf-btn btn-white">{{ __('Acheter maintenant') }}</a>
            </div>
        </div>
    </div>

    {{-- Lookbook --}}
    <div class="themesFlat">
        <div dir="ltr" class="swiper tf-swiper" data-preview="2" data-tablet="1" data-mobile-sm="1" data-mobile="1"
            data-space="0" data-pagination="1" data-pagination-sm="1" data-pagination-md="2" data-pagination-lg="2">
            <div class="swiper-wrapper">
                @foreach ([['banner-lookbook-3.jpg', [[0, 'position4', 'dropend'], [1, 'position5', 'dropstart']]], ['banner-lookbook-4.jpg', [[2, 'position6', 'dropstart'], [3, 'position4', 'dropend']]]] as $look)
                    <div class="swiper-slide">
                        <div class="banner-lookbook wrap-lookbook_hover">
                            <x-front.img class="img-banner" :path="'frontend/amerce/images/section/' . $look[0]" :alt="__('Ambiance décoration personnalisée ADJIA')" width="960" height="600" sizes="(min-width: 768px) 50vw, 100vw" :widths="[640, 960, 1280]" />
                            @foreach ($look[1] as $pin)
                                @php $lp = $lookProducts->get($pin[0]); @endphp
                                @if ($lp)
                                    @php $lpName = langConverter($lp->en_Product_Name, $lp->fr_Product_Name); @endphp
                                    <div class="lookbook-item {{ $pin[1] }}">
                                        <div class="dropdown dropup-center dropdown-custom {{ $pin[2] }}">
                                            <div role="dialog" class="tf-pin-btn bundle-pin-item" data-bs-toggle="dropdown" aria-expanded="false" aria-label="{{ $lpName }}"><span></span></div>
                                            <div class="dropdown-menu">
                                                <div class="lookbook-product">
                                                    <a href="{{ route('single.product', $lp->en_Product_Slug) }}" class="image" title="{{ $lpName }}">
                                                        <img width="88" height="88" loading="lazy" src="{{ asset(ProductImage() . $lp->Primary_Image) }}" alt="{{ $lpName }}" title="{{ $lpName }}">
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

    {{-- Collection --}}
    <section class="flat-spacing">
        <div class="container">
            <div class="tf-grid-layout md-col-2 xl-col-3 xl-gap-20">
                <div class="banner-image-text type-abs style-4">
                    <a href="{{ route('contact.us') }}" class="bn-image img-style" title="{{ __('Demander un devis') }}">
                        <x-front.img path="frontend/amerce/images/section/banner-12.jpg" :alt="__('Projet sur mesure : découpe, gravure et impression')" width="450" height="608" sizes="(min-width: 768px) 25vw, 100vw" :widths="[320, 480, 640]" />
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
                                <a href="{{ route('category.product', $bc->id) }}" class="box-image_img img-style4" title="{{ $bName }}">
                                    <x-front.img :path="CategoryImage() . $bc->Category_Icon" :alt="$bName" width="450" height="294" sizes="(min-width: 768px) 25vw, 50vw" :widths="[320, 480, 640]" />
                                </a>
                                <div class="box-image_content">
                                    <a href="{{ route('category.product', $bc->id) }}" class="title h6 fw-medium link">{{ $bName }} <i class="icon icon-ArrowUpRight"></i></a>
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
            ['id' => 'hot', 'label' => __('Tendance'), 'items' => $on_sales->count() ? $on_sales : $pool],
            ['id' => 'seller', 'label' => __('Meilleures ventes'), 'items' => $best_sellings->count() ? $best_sellings : $pool],
            ['id' => 'arrival', 'label' => __('Nouveautés'), 'items' => $new_arrivals->count() ? $new_arrivals : $pool],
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

    {{-- Banner Countdown v02 --}}
    <div class="banner-countdown-v02">
        <div class="banner-image">
            <x-front.img path="frontend/amerce/images/section/banner-13.jpg" :alt="__('Offres de saison ADJIA')" width="590" height="500" sizes="(min-width: 768px) 33vw, 100vw" :widths="[320, 480, 640]" />
        </div>
        <div class="banner-content text-center flat-spacing">
            <h2 class="sub h5 text-white wow fadeInUp">{{ __('Dépêchez-vous : offres de fin de mois') }}</h2>
            <p class="title h2 text-white letter-space-4 wow fadeInUp">{{ __("Jusqu'à -50 % de remise.") }} <br>{{ __('Durée limitée !') }}</p>
            <div class="countdown-v02 text-white wow fadeInUp">
                <div class="js-countdown cd-has-zero cd-custom" data-timer="{{ $monthEnd }}" data-labels="Jours,Heures,Min,Sec"></div>
            </div>
            <div class="wow fadeInUp"><a href="{{ route('all.product') }}" class="tf-btn btn-white">{{ __('Acheter maintenant') }}</a></div>
        </div>
        <div class="banner-image">
            <x-front.img path="frontend/amerce/images/section/banner-14.jpg" :alt="__('Créations personnalisées ADJIA')" width="590" height="500" sizes="(min-width: 768px) 33vw, 100vw" :widths="[320, 480, 640]" />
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

    {{-- Box Icon --}}
    <div class="flat-spacing">
        <div class="container">
            <div class="position-relative flat-spacing pb-0">
                <div class="br-line fake-class top-0"></div>
                <div dir="ltr" class="swiper tf-swiper" data-preview="4" data-tablet="3" data-mobile-sm="2"
                    data-mobile="1" data-space-lg="30" data-space-md="20" data-space="10" data-pagination="1"
                    data-pagination-sm="2" data-pagination-md="3" data-pagination-lg="4">
                    <div class="swiper-wrapper">
                        @foreach ([['icon-Printer', 'Impression 3D & UV', 'Grand format, durable et haute définition.'], ['icon-Package', 'Fabrication à la demande', 'Chaque pièce est produite pour vous.'], ['icon-Headset', 'Accompagnement & devis', 'Une équipe à votre écoute, du dessin à la livraison.'], ['icon-SealPercent', 'Remises sur volumes', 'Des tarifs dégressifs pour vos séries.']] as $bi)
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

    {{-- Gallery --}}
    <div class="mb-10 px-10">
        <div dir="ltr" class="swiper tf-swiper" data-laptop="6" data-preview="5" data-tablet="4" data-mobile-sm="3"
            data-mobile="2" data-space="12" data-pagination="2" data-pagination-sm="3" data-pagination-md="4"
            data-pagination-lg="6">
            <div class="swiper-wrapper">
                @foreach ($pool->take(6) as $gp)
                    @php $gName = langConverter($gp->en_Product_Name, $gp->fr_Product_Name); @endphp
                    <div class="swiper-slide">
                        <div class="gallery-item hover-img hover-overlay wow fadeInUp">
                            <div class="image img-style">
                                <img loading="lazy" width="274" height="274" src="{{ asset(ProductImage() . $gp->Primary_Image) }}" alt="{{ $gName }}" title="{{ $gName }}">
                            </div>
                            <a href="{{ route('single.product', $gp->en_Product_Slug) }}" class="box-icon hover-tooltip" aria-label="{{ $gName }}">
                                <span class="icon icon-Eye"></span>
                                <span class="tooltip">{{ __('Voir le produit') }}</span>
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
@endsection
