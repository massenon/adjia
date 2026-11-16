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
        $services = [
            ['icon' => 'icon-Printer', 'title' => 'Impression grand format, 3D et UV', 'text' => "Bâches, panneaux, supports rigides : impression nette et durable, en intérieur comme en extérieur."],
            ['icon' => 'icon-Package', 'title' => 'Impression à la demande', 'text' => "Un seul exemplaire ou une série : vos créations produites à la commande."],
            ['icon' => 'icon-Lightning', 'title' => 'Découpe laser CO2', 'text' => "Découpe précise du bois, de l'acrylique et du cuir pour des pièces sur mesure."],
            ['icon' => 'icon-Cube', 'title' => 'Découpe CNC', 'text' => "Fraisage de matériaux variés pour enseignes, décors et prototypes."],
            ['icon' => 'icon-PencilSimple', 'title' => 'Gravure et marquage', 'text' => "Personnalisation permanente de vos objets, trophées et cadeaux."],
        ];
        $tabs = [
            ['id' => 'tab-new', 'label' => 'Nouveautés', 'items' => $new_arrivals],
            ['id' => 'tab-best', 'label' => 'Meilleures ventes', 'items' => $best_sellings],
            ['id' => 'tab-sale', 'label' => 'Promotions', 'items' => $on_sales],
            ['id' => 'tab-feat', 'label' => 'Sélection', 'items' => $featured_products],
        ];
    @endphp

    {{-- H1 unique de la page --}}
    <h1 class="visually-hidden">{{ $allsettings['app_title'] }} — {{ __('Décoration 3D personnalisée, impression, découpe laser et gravure') }}</h1>

    {{-- Hero --}}
    @if ($sliders->count())
        <section class="themesFlat" aria-label="{{ __('À la une') }}">
            <div dir="ltr" class="swiper tf-swiper slider_effect_fade-md" data-preview="1" data-tablet="1"
                data-mobile-sm="1" data-mobile="1" data-space="0" data-pagination="1" data-pagination-sm="1"
                data-pagination-md="1" data-pagination-lg="1" data-auto="true" data-loop="true">
                <div class="swiper-wrapper">
                    @foreach ($sliders as $i => $slider)
                        @php
                            $sTitle = langConverter($slider->en_Title, $slider->fr_Title);
                            $bg = asset(SliderImage() . $slider->Background_Image);
                        @endphp
                        <div class="swiper-slide">
                            <div class="banner-image-text type-abs style-3 overflow-hidden">
                                <a href="{{ route('all.product') }}" class="bn-image" tabindex="-1" aria-hidden="true">
                                    <img @if ($i > 0) loading="lazy" @else fetchpriority="high" @endif width="1920" height="760" src="{{ $bg }}" alt="{{ $sTitle }}" title="{{ $sTitle }}">
                                </a>
                                <div class="bn-content">
                                    <div class="d-grid">
                                        <div class="fade-item fade-item-1">
                                            <p class="text-white text-caption-01 text-uppercase mb-8">{{ langConverter($slider->en_Sub_Title, $slider->fr_Sub_Title) }}</p>
                                            <h2 class="title h1 fw-medium text-white">{{ $sTitle }}</h2>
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
                <div class="sw-line-default style-2 tf-sw-pagination mt-10"></div>
            </div>
        </section>
    @endif

    {{-- Services --}}
    <section class="flat-spacing" aria-labelledby="services-title">
        <div class="container">
            <div class="sect-heading type-2 text-center wow fadeInUp">
                <h2 class="s-title" id="services-title">{{ __('Nos services de fabrication') }}</h2>
                <p class="s-desc text-body-1 cl-text-2">{{ __("L'imprimerie de choix pour tous vos grands ou petits projets.") }}</p>
            </div>
            <div class="row g-3">
                @foreach ($services as $svc)
                    <div class="col-6 col-lg-4 col-xl">
                        <article class="service-card wow fadeInUp">
                            <span class="icon {{ $svc['icon'] }} mb-16 d-block" aria-hidden="true"></span>
                            <h3 class="h6 fw-medium mb-8">{{ __($svc['title']) }}</h3>
                            <p class="cl-text-2 text-caption-01">{{ __($svc['text']) }}</p>
                        </article>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Catégories --}}
    @php $cats = Category_Des_Icon(); @endphp
    @if ($cats->count())
        <section class="flat-spacing pt-0" aria-labelledby="cat-title">
            <div class="container">
                <div class="sect-heading type-2 text-center wow fadeInUp">
                    <h2 class="s-title" id="cat-title">{{ __('Décoration 3D personnalisée') }}</h2>
                    <p class="s-desc text-body-1 cl-text-2">{{ __('Des pièces uniques, créées sur mesure pour sublimer votre intérieur avec style et originalité.') }}</p>
                </div>
            </div>
            <div class="px-10">
                <div dir="ltr" class="swiper tf-swiper" data-laptop="5" data-preview="4" data-tablet="3" data-mobile-sm="2"
                    data-mobile="1" data-space="10" data-pagination="1" data-pagination-sm="2" data-pagination-md="3" data-pagination-lg="5">
                    <div class="swiper-wrapper">
                        @foreach ($cats as $cat)
                            @php $cName = langConverter($cat->en_Category_Name, $cat->fr_Category_Name); @endphp
                            <div class="swiper-slide">
                                <div class="category-v03 hover-img4 wow fadeInUp">
                                    <a href="{{ route('category.product', $cat->id) }}" class="cate-image img-style4" title="{{ $cName }}">
                                        <img loading="lazy" width="372" height="490" src="{{ asset(CategoryImage() . $cat->Category_Icon) }}" alt="{{ $cName }}" title="{{ $cName }}">
                                    </a>
                                    <div class="cate-content">
                                        <a href="{{ route('category.product', $cat->id) }}" class="cate_name h6 fw-medium">{{ $cName }} <i class="icon icon-ArrowUpRight1"></i></a>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <div class="sw-line-default tf-sw-pagination mt-16 d-md-none"></div>
                </div>
            </div>
        </section>
    @endif

    {{-- Produits (onglets) --}}
    <section class="flat-spacing pt-0" aria-labelledby="products-title">
        <div class="container">
            <div class="sect-heading type-2 text-center wow fadeInUp">
                <h2 class="s-title" id="products-title">{{ __('Nos créations à personnaliser') }}</h2>
                <p class="s-desc text-body-1 cl-text-2">{{ __('Horloges, porte-clés, tableaux, enseignes, trophées… tout est personnalisable.') }}</p>
            </div>
            <ul class="nav justify-content-center gap-3 mb-4" role="tablist">
                @foreach ($tabs as $k => $tab)
                    @if ($tab['items']->count())
                        <li class="nav-item" role="presentation">
                            <button class="tf-btn {{ $loop->first ? '' : 'btn-stroke' }} small" data-bs-toggle="tab" data-bs-target="#{{ $tab['id'] }}" type="button" role="tab" aria-controls="{{ $tab['id'] }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}">{{ __($tab['label']) }}</button>
                        </li>
                    @endif
                @endforeach
            </ul>
            <div class="tab-content">
                @foreach ($tabs as $tab)
                    @if ($tab['items']->count())
                        <div class="tab-pane fade {{ $loop->first ? 'show active' : '' }}" id="{{ $tab['id'] }}" role="tabpanel">
                            <div class="row g-3 g-lg-4">
                                @foreach ($tab['items'] as $product)
                                    <div class="col-6 col-md-4 col-xl-3"><x-front.product-card :product="$product" /></div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                @endforeach
            </div>
            <div class="text-center mt-32">
                <a href="{{ route('all.product') }}" class="tf-btn animate-btn">{{ __('Voir tous les produits') }}</a>
            </div>
        </div>
    </section>

    {{-- Bandeau promo --}}
    <section class="banner-countdown-v01 bg-primary" aria-label="{{ __('Devis') }}">
        <div class="container-2">
            <div class="content">
                <div class="col-left">
                    <h2 class="h3 text-white mb-8">{{ __('Un projet sur mesure ?') }}</h2>
                    <p class="text-white">{{ __('Décrivez-nous votre idée : nous vous répondons avec un devis rapide.') }}</p>
                </div>
                <a href="{{ route('contact.us') }}" class="tf-btn btn-white">{{ __('Demander un devis') }}</a>
            </div>
        </div>
    </section>

    {{-- À propos --}}
    <section class="flat-spacing" aria-labelledby="about-title">
        <div class="container">
            <div class="row align-items-center g-4">
                <div class="col-lg-6">
                    <img loading="lazy" class="w-100 rounded" width="640" height="480"
                        src="https://adjiacompany.com/public/uploaded_files/about_us_page/charpentier-male-coupant-du-bois_274679-32924.jpg"
                        alt="{{ __('Atelier ADJIA : découpe et fabrication sur mesure') }}" title="{{ __('Atelier ADJIA') }}">
                </div>
                <div class="col-lg-6">
                    <p class="text-primary fw-semibold text-uppercase mb-8">ADJIA</p>
                    <h2 id="about-title" class="h2 mb-16">{{ __("L'imprimerie de choix pour tous vos grands ou petits projets d'impression") }}</h2>
                    <p class="cl-text-2 mb-16">{{ __("Chez ADJIA, notre objectif est de vous offrir le service d'impression le plus simple et le plus fiable que vous ayez jamais utilisé : événement spécial, cadeau unique ou communication visuelle pour votre entreprise.") }}</p>
                    <p class="cl-text-2 mb-24">{{ __('Pochettes, porte-clés, tableaux 2D et 3D, horloges murales, enseignes, trophées, cadres calendriers… chaque produit est conçu avec soin pour répondre à vos besoins.') }}</p>
                    <a href="{{ route('about.us') }}" class="tf-btn animate-btn">{{ __('Découvrir ADJIA') }}</a>
                </div>
            </div>
        </div>
    </section>

    {{-- Témoignages --}}
    @if ($testimonial->count())
        <section class="flat-spacing pt-0" aria-labelledby="testi-title">
            <div class="container">
                <div class="sect-heading type-2 text-center wow fadeInUp">
                    <h2 class="s-title" id="testi-title">{{ __('Ils nous font confiance') }}</h2>
                </div>
                <div dir="ltr" class="swiper tf-swiper" data-preview="3" data-tablet="2" data-mobile-sm="1" data-mobile="1" data-space-lg="30" data-space-md="15" data-space="10" data-pagination="1" data-pagination-sm="1" data-pagination-md="2" data-pagination-lg="3">
                    <div class="swiper-wrapper">
                        @foreach ($testimonial as $t)
                            <div class="swiper-slide">
                                <figure class="service-card m-0">
                                    <div class="d-flex mb-12" role="img" aria-label="{{ $t->star }}/5">
                                        @for ($i = 1; $i <= 5; $i++)<i class="icon icon-Star {{ $i <= (int) $t->star ? '' : 'opacity-25' }}"></i>@endfor
                                    </div>
                                    <blockquote class="mb-16 cl-text-2">« {{ langConverter($t->en_Description, $t->fr_Description) }} »</blockquote>
                                    <figcaption class="d-flex align-items-center gap-12">
                                        <img loading="lazy" class="rounded-circle" width="48" height="48" src="{{ asset(TestimonialImage() . $t->Image) }}" alt="{{ $t->Name }}" title="{{ $t->Name }}">
                                        <span class="fw-medium">{{ $t->Name }}</span>
                                    </figcaption>
                                </figure>
                            </div>
                        @endforeach
                    </div>
                    <div class="sw-line-default tf-sw-pagination mt-16"></div>
                </div>
            </div>
        </section>
    @endif

    {{-- Blog --}}
    @if ($blogs->count())
        <section class="flat-spacing pt-0" aria-labelledby="blog-title">
            <div class="container">
                <div class="sect-heading type-2 text-center wow fadeInUp">
                    <h2 class="s-title" id="blog-title">{{ __('Actualités & inspirations') }}</h2>
                </div>
                <div class="row g-4">
                    @foreach ($blogs->take(3) as $b)
                        @php $bTitle = langConverter($b->en_Title, $b->fr_Title); @endphp
                        <div class="col-md-6 col-lg-4">
                            <article class="wow fadeInUp">
                                <a href="{{ route('blog.details', $b->id) }}" class="d-block mb-16" title="{{ $bTitle }}">
                                    <img loading="lazy" class="w-100 rounded" width="400" height="260" src="{{ asset(BlogImage() . $b->Small_Image) }}" alt="{{ $bTitle }}" title="{{ $bTitle }}">
                                </a>
                                <time class="text-caption-01 cl-text-3" datetime="{{ $b->created_at->toDateString() }}">{{ $b->created_at->translatedFormat('d F Y') }}</time>
                                <h3 class="h5 mt-8"><a href="{{ route('blog.details', $b->id) }}" class="link">{{ $bTitle }}</a></h3>
                            </article>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif
@endsection
