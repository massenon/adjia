@extends('front.layouts.master')
@section('title', seo_field('about-us', 'title', __('À propos d’Adjia Company')))
@section('description', seo_field('about-us', 'description', __('Découvrez Adjia Company : impression grand format, 3D et UV, découpe laser CO2, CNC, gravure et marquage, décoration 3D personnalisée. Notre histoire, notre savoir-faire et nos engagements.')))
@section('keywords', $keywords ?? '')

@php
    $crumbs = [[__('Accueil'), route('front')], [__('À propos'), null]];
    $about = siteContentAboutPage('about_us');
    $feat = siteContentAboutPage('features');
    $pick = fn ($en, $fr) => trim((string) (langConverter($en, $fr) ?: $en));
    $aboutTitle = $about ? $pick($about->en_Title_One, $about->fr_Title_One) : '';
    $aboutText = $about ? $pick($about->en_Description_One, $about->fr_Description_One) : '';
    $ph = config('atelier.photos');
    $aboutImg = ($about && $about->Image && file_exists(public_path(aboutUsPage() . $about->Image))) ? asset(aboutUsPage() . $about->Image) : null;
    $features = [];
    if ($feat) {
        foreach (['One', 'Two', 'Three'] as $n) {
            $t = $pick($feat->{'en_Title_' . $n}, $feat->{'fr_Title_' . $n});
            if ($t !== '') {
                $icon = $feat->{'Icon_' . $n};
                $features[] = [
                    'title' => $t,
                    'text' => $pick($feat->{'en_Description_' . $n}, $feat->{'fr_Description_' . $n}),
                    'icon' => ($icon && file_exists(public_path(aboutUsPage() . $icon))) ? asset(aboutUsPage() . $icon) : null,
                ];
            }
        }
    }
    $expertises = [
        [__('Impression grand format, 3D et UV'), 'impression'],
        [__('Impression à la demande'), 'impression-a-la-demande'],
        [__('Découpe laser CO2'), 'decoupe-laser-co2'],
        [__('Découpe CNC'), 'decoupe-cnc'],
        [__('Gravure et marquage'), 'gravure-marquage'],
    ];
    $gallery = $image_gallery->filter(fn ($g) => $g->Image && file_exists(public_path(ImageGallery() . $g->Image)))->values();
@endphp

@section('json_ld')
    @include('front.pages.partials.breadcrumb_ld', ['crumbs' => $crumbs])
    <script type="application/ld+json">
    {!! json_encode([
        '@' . 'context' => 'https://schema.org',
        '@type' => 'AboutPage',
        'name' => __('À propos d’Adjia Company'),
        'url' => route('about.us'),
        'about' => ['@id' => url('/') . '#organization'],
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}
    </script>
@endsection

@push('head_css')
    <link rel="stylesheet" href="{{ asset('frontend/amerce/css/adjia-pages.css') }}">
@endpush

@section('content')
    @include('front.pages.partials.page_title', ['crumbs' => $crumbs, 'h1' => __('À propos d’Adjia Company'), 'lead' => __('Impression, découpe laser, CNC et gravure : nous donnons forme à vos idées de décoration et de personnalisation.')])

    <section class="section-main-about flat-spacing">
        <div class="container">
            <div class="row align-items-center gy-4">
                <div class="col-md-6">
                    <div class="hero-image about-img">
                        @if ($aboutImg)
                            <img loading="lazy" width="630" height="520" src="{{ $aboutImg }}" alt="{{ __('L’atelier et l’équipe d’Adjia Company') }}" title="{{ __('L’atelier et l’équipe d’Adjia Company') }}">
                        @else
                            <x-front.img :path="$ph['equipe']['path']" :alt="$ph['equipe']['alt']" width="960" height="1280" sizes="(min-width: 768px) 45vw, 100vw" :widths="[480, 640, 960]" :priority="true" />
                        @endif
                    </div>
                </div>
                <div class="col-md-6">
                    <h2 class="text-capitalize h3 mb-16">{!! $aboutTitle !== '' ? strip_tags($aboutTitle, '<br>') : __('Précision, créativité et exigence au service de vos projets') !!}</h2>
                    @if ($aboutText !== '')
                        <div class="text-body-1 about-text">{!! clean($aboutText) !!}</div>
                    @else
                        <p class="text-body-1">{{ __('Adjia Company est un atelier de fabrication qui réunit l’impression grand format, 3D et UV, la découpe laser CO2, la CNC, la gravure et le marquage. Nous accompagnons particuliers et professionnels, de l’idée à la pièce finie.') }}</p>
                    @endif
                    <div class="d-flex flex-wrap gap-12 mt-24">
                        <a href="{{ route('services') }}" class="tf-btn animate-btn">{{ __('Découvrir nos services') }}</a>
                        <a href="{{ route('all.product') }}" class="tf-btn btn-stroke">{{ __('Voir nos produits') }}</a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="flat-spacing pt-0" aria-labelledby="about-expertises">
        <div class="container">
            <div class="sect-heading type-2 text-center">
                <h2 class="s-title h3" id="about-expertises">{{ __('Notre savoir-faire') }}</h2>
                <p class="s-desc text-body-1 cl-text-2">{{ __('Cinq expertises complémentaires pour réaliser vos projets sur mesure.') }}</p>
            </div>
            <ul class="expertise-grid">
                @foreach ($expertises as $i => $e)
                    <li>
                        <a href="{{ route('services') }}#{{ $e[1] }}" class="service-card link" title="{{ $e[0] }}">
                            <span class="service-num" aria-hidden="true">{{ sprintf('%02d', $i + 1) }}</span>
                            <h3 class="h5 mb-0">{{ $e[0] }}</h3>
                            <span class="fw-medium text-primary">{{ __('En savoir plus') }} <i class="icon icon-ArrowRight" aria-hidden="true"></i></span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>

    <section class="flat-spacing pt-0" aria-labelledby="about-atelier">
        <div class="container">
            <div class="sect-heading type-2 text-center">
                <h2 class="s-title h3" id="about-atelier">{{ __('L’atelier en images') }}</h2>
                <p class="s-desc text-body-1 cl-text-2">{{ __('Notre équipe au travail : découpe, assemblage et finition de vos enseignes. Cliquez sur une photo pour l’agrandir.') }}</p>
            </div>
            <div class="row align-items-center gy-4">
                <div class="col-lg-8">
                    <ul class="adjia-gallery adjia-gallery-3 js-lightbox">
                        @foreach ($ph as $photo)
                            <li>
                                <a href="{{ asset($photo['path']) }}" data-pswp-width="{{ $photo['width'] }}" data-pswp-height="{{ $photo['height'] }}" title="{{ $photo['alt'] }}" aria-label="{{ __('Agrandir : :label', ['label' => $photo['alt']]) }}">
                                    <x-front.img :path="$photo['path']" :alt="$photo['alt']" width="{{ $photo['width'] }}" height="{{ $photo['height'] }}" sizes="(min-width: 992px) 22vw, 31vw" :widths="[320, 480]" />
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
                <div class="col-lg-4">
                    @include('front.partials.atelier-video', ['key' => '07'])
                </div>
            </div>
        </div>
    </section>

    @if (count($features))
        <section class="flat-spacing pt-0" aria-labelledby="about-why">
            <div class="container">
                <div class="sect-heading type-2 text-center">
                    <h2 class="s-title h3" id="about-why">{{ __('Pourquoi nous choisir') }}</h2>
                </div>
                <div class="row gy-4">
                    @foreach ($features as $f)
                        <div class="col-md-4">
                            <div class="why-item text-center">
                                @if ($f['icon'])
                                    <img loading="lazy" width="64" height="64" src="{{ $f['icon'] }}" alt="{{ $f['title'] }}" title="{{ $f['title'] }}">
                                @endif
                                <h3 class="h5 mb-8">{{ $f['title'] }}</h3>
                                <p class="cl-text-2">{{ $f['text'] }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @if ($company_stories->count())
        <section class="flat-spacing pt-0" aria-labelledby="about-story">
            <div class="container">
                <div class="sect-heading type-2 text-center">
                    <h2 class="s-title h3" id="about-story">{{ __('Notre parcours') }}</h2>
                </div>
                <ol class="story-list">
                    @foreach ($company_stories as $story)
                        <li>
                            <span class="story-year h4">{{ $story->Year }}</span>
                            <p class="cl-text-2">{{ $pick($story->en_Description, $story->fr_Description) }}</p>
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>
    @endif

    @if ($gallery->count())
        <section class="flat-spacing pt-0" aria-labelledby="about-gallery">
            <div class="container">
                <div class="sect-heading type-2 text-center">
                    <h2 class="s-title h3" id="about-gallery">{{ __('Nos réalisations') }}</h2>
                </div>
                <ul class="about-gallery">
                    @foreach ($gallery as $i => $g)
                        <li>
                            <img loading="lazy" width="300" height="300" src="{{ asset(ImageGallery() . $g->Image) }}"
                                alt="{{ __('Réalisation Adjia Company') }} {{ $i + 1 }}" title="{{ __('Réalisation Adjia Company') }} {{ $i + 1 }}">
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    @if ($testimonials->count())
        <section class="flat-spacing pt-0" aria-labelledby="about-testimonials">
            <div class="container">
                <div class="sect-heading type-2 text-center">
                    <h2 class="s-title h3" id="about-testimonials">{{ __('Ils nous font confiance') }}</h2>
                    <p class="s-desc text-body-1 cl-text-2">{{ __('Les retours de nos clients sur leurs projets.') }}</p>
                </div>
                <div dir="ltr" class="swiper tf-swiper" data-preview="2" data-tablet="2" data-mobile-sm="1" data-mobile="1"
                    data-space-lg="60" data-space-md="30" data-space="15" data-pagination="1" data-pagination-sm="2"
                    data-pagination-md="2" data-pagination-lg="2">
                    <div class="swiper-wrapper">
                        @foreach ($testimonials as $t)
                            @php $tImg = ($t->Image && file_exists(public_path(IMG_TESTIMONIAL . $t->Image))) ? asset(IMG_TESTIMONIAL . $t->Image) : null; @endphp
                            <div class="swiper-slide">
                                <div class="testimonial-v01 style-1 style-def">
                                    @if ($tImg)
                                        <div class="tes-image">
                                            <img loading="lazy" width="285" height="380" src="{{ $tImg }}" alt="{{ __('Portrait de') }} {{ $t->Name }}" title="{{ $t->Name }}">
                                        </div>
                                    @endif
                                    <div class="tes-content">
                                        <div class="star-wrap d-flex align-items-center" role="img" aria-label="{{ (int) $t->star }} {{ __('étoiles sur 5') }}">
                                            @for ($s = 0; $s < max(1, min(5, (int) $t->star)); $s++)
                                                <i class="icon icon-Star fs-24" aria-hidden="true"></i>
                                            @endfor
                                        </div>
                                        <div class="tes_author">
                                            <p class="author-name h5 fw-medium">{{ $t->Name }}</p>
                                        </div>
                                        <blockquote class="tes_text h6">“{{ $pick($t->en_Description, $t->fr_Description) }}”</blockquote>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <div class="sw-dot-default tf-sw-pagination"></div>
                </div>
            </div>
        </section>
    @endif

    <section class="flat-spacing pt-0">
        <div class="container">
            <div class="cs-cta cs-cta-lg text-center">
                <h2 class="h3 mb-8">{{ __('Un projet à réaliser ?') }}</h2>
                <p class="text-body-1 cl-text-2 mb-24">{{ __('Parlez-nous de votre idée, nous vous proposons la meilleure technique et un devis clair.') }}</p>
                <a href="{{ route('contact.us') }}#contact-form" class="tf-btn animate-btn" data-quote-open>{{ __('Demander un devis') }}</a>
                <a href="{{ route('faq') }}" class="tf-btn btn-stroke">{{ __('Consulter la FAQ') }}</a>
            </div>
        </div>
    </section>
@endsection

@push('post_script')
    <script src="{{ asset('frontend/amerce/js/pages/lightbox.js') }}" defer data-css="{{ asset('frontend/amerce/css/photoswipe.css') }}"
        data-lightbox="{{ asset('frontend/amerce/js/plugin/photoswipe-lightbox.umd.min.js') }}" data-pswp="{{ asset('frontend/amerce/js/plugin/photoswipe.umd.min.js') }}"></script>
@endpush
