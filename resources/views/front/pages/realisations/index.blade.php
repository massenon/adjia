@extends('front.layouts.master')
@section('title', seo_field('realisations', 'title', __('Nos réalisations : enseignes, trophées, plaques et décoration fabriqués par ADJIA')))
@section('description', seo_field('realisations', 'description', __('Photos et vidéos de réalisations sorties de l’atelier ADJIA à Abomey-Calavi : enseignes lumineuses, trophées en acrylique, plaques professionnelles et décoration sur mesure.')))
@section('keywords', seo_field('realisations', 'keywords', __('réalisations ADJIA, enseignes, trophées, plaques, décoration, atelier')))

@php
    $crumbs = [[__('Accueil'), route('front')], [__('Nos réalisations'), null]];
    $temoignages = $videos->filter->aTemoignage();
    $autresVideos = $videos->reject->aTemoignage();
    $total = $photos->count() + $videos->count();
    $pageTitle = seo_field('realisations', 'title', __('Nos réalisations'));
@endphp

@section('json_ld')
    @include('front.pages.partials.breadcrumb_ld', ['crumbs' => $crumbs])
    <script type="application/ld+json">
    {!! json_encode([
        '@' . 'context' => 'https://schema.org',
        '@type' => 'CollectionPage',
        'name' => $pageTitle,
        'url' => route('realisations.index'),
        'description' => seo_field('realisations', 'description', ''),
        'about' => ['@id' => url('/') . '#organization'],
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}
    </script>
    @foreach ($videos as $v)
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
    <link rel="stylesheet" href="{{ asset('frontend/amerce/css/pages/showcase.css') }}?v={{ filemtime(public_path('frontend/amerce/css/pages/showcase.css')) }}">
@endpush

@section('content')
    @include('front.pages.partials.page_title', ['crumbs' => $crumbs, 'h1' => __('Nos réalisations'), 'lead' => __('Enseignes, trophées, plaques et décoration : des fabrications réelles, sorties de notre atelier d’Abomey-Calavi.')])

    <section class="flat-spacing pb-0" aria-labelledby="real-filters-title">
        <div class="container">
            <h2 class="visually-hidden" id="real-filters-title">{{ __('Filtrer les réalisations') }}</h2>
            <div class="real-filters" role="group" aria-labelledby="real-filters-title" id="real-filters">
                <button type="button" class="real-filter is-active" data-filter="all" aria-pressed="true">{{ __('Toutes') }}</button>
                @foreach ($categories as $cle => $libelle)
                    <button type="button" class="real-filter" data-filter="{{ $cle }}" aria-pressed="false">{{ $libelle }}</button>
                @endforeach
            </div>
            <p class="visually-hidden" id="real-status" role="status" aria-live="polite" data-template="{{ __(':n réalisation(s) affichée(s)') }}"></p>
        </div>
    </section>

    @if ($photos->isNotEmpty())
        <section class="flat-spacing" aria-labelledby="real-photos" id="photos" data-real-section>
            <div class="container">
                <h2 class="h4 mb-24" id="real-photos">{{ __('Photos de l’atelier et de nos fabrications') }}</h2>
                <ul class="adjia-gallery adjia-gallery-4 js-lightbox">
                    @foreach ($photos as $p)
                        <li data-categorie="{{ $p->categorie }}">
                            <a href="{{ asset($p->fichier) }}" data-pswp-width="{{ $p->largeur }}" data-pswp-height="{{ $p->hauteur }}" title="{{ $p->titre }}" aria-label="{{ __('Agrandir : :label', ['label' => $p->titre]) }}">
                                <x-front.img :path="$p->fichier" :alt="$p->description ?: $p->titre" :width="$p->largeur" :height="$p->hauteur" sizes="(min-width: 992px) 23vw, 48vw" :widths="[320, 480, 640]" :lazy="! $loop->first" :priority="$loop->first" />
                                <span class="adjia-gallery-cap" aria-hidden="true">{{ $p->titre }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    @if ($temoignages->isNotEmpty())
        <section class="flat-spacing pt-0" aria-labelledby="real-temoignages" id="temoignages" data-real-section>
            <div class="container">
                <div class="sect-heading type-2 text-center">
                    <h2 class="s-title h3" id="real-temoignages">{{ __('Ils nous ont fait confiance') }}</h2>
                </div>
                <div class="video-grid video-grid-wide">
                    @foreach ($temoignages as $v)
                        <x-front.video-card :realisation="$v" :testimonial="true" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @if ($autresVideos->isNotEmpty())
        <section class="flat-spacing pt-0" aria-labelledby="real-videos" id="videos" data-real-section>
            <div class="container">
                <div class="sect-heading type-2 text-center">
                    <h2 class="s-title h3" id="real-videos">{{ __('Nos réalisations en vidéo') }}</h2>
                    <p class="s-desc text-body-1 cl-text-2">{{ __('Lancez la lecture au clic : aucune vidéo ne démarre toute seule.') }}</p>
                </div>
                <div class="video-grid">
                    @foreach ($autresVideos as $v)
                        <x-front.video-card :realisation="$v" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @if ($total === 0)
        <section class="flat-spacing pt-0">
            <div class="container"><p class="text-center cl-text-2">{{ __('Nos réalisations arrivent très bientôt. En attendant, parlez-nous de votre projet.') }}</p></div>
        </section>
    @endif

    <section class="flat-spacing pt-0">
        <div class="container">
            <div class="cs-cta cs-cta-lg text-center">
                <h2 class="h3 mb-8">{{ __('Un projet similaire ?') }}</h2>
                <p class="text-body-1 cl-text-2 mb-24">{{ __('Décrivez-nous votre besoin : le devis est gratuit.') }}</p>
                <a href="{{ route('contact.us') }}#contact-form" class="tf-btn animate-btn" data-quote-open data-quote-service="autre">{{ __('Demander un devis gratuit') }}</a>
                <a href="{{ route('services') }}" class="tf-btn btn-stroke">{{ __('Découvrir nos services') }}</a>
            </div>
        </div>
    </section>
@endsection

@push('post_script')
    <script src="{{ asset('frontend/amerce/js/pages/realisations.js') }}" defer></script>
    <script src="{{ asset('frontend/amerce/js/pages/lightbox.js') }}" defer data-css="{{ asset('frontend/amerce/css/photoswipe.css') }}"
        data-lightbox="{{ asset('frontend/amerce/js/plugin/photoswipe-lightbox.umd.min.js') }}" data-pswp="{{ asset('frontend/amerce/js/plugin/photoswipe.umd.min.js') }}"></script>
@endpush
