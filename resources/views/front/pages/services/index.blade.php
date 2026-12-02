@extends('front.layouts.master')
@section('title', seo_field('services', 'title', __('Nos services : impression, découpe laser CO2, CNC et gravure')))
@section('description', seo_field('services', 'description', __('Impression grand format, 3D et UV, impression à la demande, découpe laser CO2, découpe CNC, gravure et marquage : découvrez les services d’Adjia Company et demandez votre devis.')))
@section('keywords', __('impression grand format, impression UV, impression 3D, impression à la demande, découpe laser CO2, découpe CNC, gravure, marquage, personnalisation'))

@php
    $crumbs = [[__('Accueil'), route('front')], [__('Nos services'), null]];
    $steps = [
        [__('Votre demande'), __('Décrivez votre projet : usage, matière, dimensions, quantité et fichier si vous en avez un.')],
        [__('Devis détaillé'), __('Nous étudions la faisabilité et vous envoyons une proposition claire et gratuite.')],
        [__('Fabrication'), __('Après votre validation, nous produisons votre commande avec soin.')],
        [__('Livraison'), __('Votre commande est contrôlée puis livrée ou mise à disposition.')],
    ];
    $faqItems = [];
    foreach ($faqs as $fq) {
        $q = trim(langConverter($fq->question, $fq->question_fr) ?: $fq->question);
        $a = trim(langConverter($fq->answer, $fq->answer_fr) ?: $fq->answer);
        if ($q !== '' && $a !== '') {
            $faqItems[] = [$q, $a];
        }
    }
    $materials = collect($services)->pluck('materials')->flatten()->unique()->values();
@endphp

@section('json_ld')
    @include('front.pages.partials.breadcrumb_ld', ['crumbs' => $crumbs])
    <script type="application/ld+json">
    {!! json_encode([
        '@' . 'context' => 'https://schema.org',
        '@type' => 'ItemList',
        'name' => __('Services Adjia Company'),
        'itemListElement' => array_map(fn ($s, $i) => [
            '@type' => 'ListItem',
            'position' => $i + 1,
            'item' => [
                '@type' => 'Service',
                'name' => $s['name'],
                'description' => $s['intro'],
                'url' => route('services') . '#' . $s['id'],
                'provider' => ['@id' => url('/') . '#organization'],
            ],
        ], $services, array_keys($services)),
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}
    </script>
    @if (count($faqItems))
        @include('front.partials.faq-jsonld', ['faqItems' => $faqItems])
    @endif
@endsection

@push('head_css')
    <link rel="stylesheet" href="{{ asset('frontend/amerce/css/adjia-pages.css') }}">
    <link rel="stylesheet" href="{{ asset('frontend/amerce/css/pages/showcase.css') }}?v={{ filemtime(public_path('frontend/amerce/css/pages/showcase.css')) }}">
@endpush

@section('content')
    {{-- Hero : le seul H1 de la page --}}
    <section class="flat-spacing-2 pb-0">
        <div class="container">
            <nav class="breadcrumbs mb-24" aria-label="{{ __('Fil d’Ariane') }}">
                <a href="{{ route('front') }}" class="text-caption-01 cl-text-3 link">{{ __('Accueil') }}</a>
                <i class="icon icon-CaretRightThin cl-text-3" aria-hidden="true"></i>
                <p class="text-caption-01 d-inline" aria-current="page">{{ __('Nos services') }}</p>
            </nav>
            <div class="svc-hero">
                <div class="svc-hero-grid">
                    <div>
                        <h1 class="h2 svc-hero-title">{{ __('Nos services') }}</h1>
                        <p class="text-body-1 cl-text-2">{{ __('Impression, découpe, gravure : cinq savoir-faire réunis dans un seul atelier à Abomey-Calavi, pour donner forme à vos enseignes, trophées, plaques et décorations.') }}</p>
                        <div class="svc-hero-actions">
                            <a href="{{ route('contact.us') }}#contact-form" class="tf-btn animate-btn" data-quote-open>{{ __('Demander un devis gratuit') }}</a>
                            <a href="{{ route('realisations.index') }}" class="tf-btn btn-stroke">{{ __('Voir nos réalisations') }}</a>
                        </div>
                        <ul class="svc-hero-nav" aria-label="{{ __('Accès rapide aux services') }}">
                            @foreach ($services as $s)
                                <li><a href="#{{ $s['id'] }}" class="link fw-medium">{{ __($s['short']) }}</a></li>
                            @endforeach
                        </ul>
                    </div>
                    <figure class="svc-hero-media">
                        <x-front.img :path="config('atelier.photos.equipe.path')" :alt="config('atelier.photos.equipe.alt')" width="960" height="1280" sizes="(min-width: 992px) 40vw, 100vw" :widths="[480, 640, 960]" :priority="true" />
                    </figure>
                </div>
            </div>
        </div>
    </section>

    {{-- Chiffres vérifiables : comptés en base de données --}}
    <section class="flat-spacing pb-0" aria-label="{{ __('Adjia Company en chiffres') }}">
        <div class="container">
            <ul class="svc-stats">
                <li><strong>{{ count($services) }}</strong>{{ __('services') }}</li>
                <li><strong>{{ $stats['categories'] }}</strong>{{ __('catégories de produits') }}</li>
                <li><strong>{{ $stats['produits'] }}</strong>{{ __('produits personnalisables') }}</li>
                @if ($stats['videos'] > 0)
                    <li><strong>{{ $stats['videos'] }}</strong>{{ __('réalisations en vidéo') }}</li>
                @endif
            </ul>
        </div>
    </section>

    {{-- Cinq services en alternance image / texte --}}
    <section class="flat-spacing" aria-label="{{ __('Détail de nos services') }}">
        <div class="container">
            @foreach ($services as $i => $s)
                @php $photo = config('atelier.photos.' . $s['image']); @endphp
                <article class="svc-block {{ $i % 2 ? 'svc-block-rev' : '' }}" id="{{ $s['id'] }}">
                    <div class="svc-media">
                        <x-front.img :path="$photo['path']" :alt="$photo['alt']" width="960" height="1280" sizes="(min-width: 992px) 45vw, 100vw" :widths="[480, 640, 960]" />
                        @if ($s['video'])
                            <div class="svc-media-video">
                                @include('front.partials.atelier-video', ['key' => $s['video']])
                            </div>
                        @endif
                    </div>
                    <div>
                        <p class="svc-kicker"><i class="icon {{ $s['icon'] }}" aria-hidden="true"></i><span>{{ sprintf('%02d', $i + 1) }}</span></p>
                        <h2 class="h3 mb-12">{{ __($s['name']) }}</h2>
                        <p class="text-body-1 cl-text-2">{{ __($s['intro']) }}</p>
                        <ul class="svc-fab">
                            @foreach ($s['fab'] as $f)
                                <li><i class="icon icon-CheckCircle1" aria-hidden="true"></i><span><strong>{{ __($f[0]) }}</strong><span class="cl-text-2">{{ __($f[1]) }}</span></span></li>
                            @endforeach
                        </ul>
                        <h3 class="svc-subtitle">{{ __('Matériaux travaillés') }}</h3>
                        <ul class="svc-tags">
                            @foreach ($s['materials'] as $m)<li>{{ __($m) }}</li>@endforeach
                        </ul>
                        <h3 class="svc-subtitle">{{ __('Applications') }}</h3>
                        <ul class="svc-tags">
                            @foreach ($s['applications'] as $a)<li>{{ __($a) }}</li>@endforeach
                        </ul>
                        <div class="d-flex flex-wrap gap-12 mt-24">
                            <a href="{{ route('contact.us') }}#contact-form" class="tf-btn animate-btn" data-quote-open data-quote-service="{{ $s['id'] }}" title="{{ __($s['cta']) }}">{{ __('Demander un devis') }}</a>
                            <a href="{{ route('all.product') }}" class="tf-btn btn-stroke" title="{{ __('Voir nos produits personnalisables') }}">{{ __('Voir nos produits') }}</a>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    </section>

    <section class="flat-spacing pt-0" aria-labelledby="svc-steps">
        <div class="container">
            <div class="sect-heading type-2 text-center">
                <h2 class="s-title h3" id="svc-steps">{{ __('Comment ça marche') }}</h2>
                <p class="s-desc text-body-1 cl-text-2">{{ __('Un parcours simple, de votre idée à la livraison.') }}</p>
            </div>
            <ol class="services-steps">
                @foreach ($steps as $i => $st)
                    <li>
                        <span class="step-num h4" aria-hidden="true">{{ $i + 1 }}</span>
                        <h3 class="h5 mb-8">{{ $st[0] }}</h3>
                        <p class="cl-text-2">{{ $st[1] }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    <section class="flat-spacing pt-0" aria-labelledby="svc-materials">
        <div class="container">
            <h2 class="h4 mb-16" id="svc-materials">{{ __('Les matériaux que nous travaillons') }}</h2>
            <ul class="svc-tags">
                @foreach ($materials as $m)<li>{{ __($m) }}</li>@endforeach
            </ul>
            <p class="cl-text-2 mt-16 mb-0">{{ __('Un matériau précis en tête ? Indiquez-le dans votre demande : nous validons la faisabilité avant de vous chiffrer le projet.') }}</p>
        </div>
    </section>

    @if ($produits->count())
        <section class="flat-spacing pt-0" aria-labelledby="svc-products">
            <div class="container">
                <h2 class="h4 mb-16" id="svc-products">{{ __('Quelques produits à personnaliser') }}</h2>
                <div class="svc-products">
                    @foreach ($produits as $p)
                        @php $pName = langConverter($p->en_Product_Name, $p->fr_Product_Name); @endphp
                        <a href="{{ route('single.product', $p->en_Product_Slug) }}" class="svc-product" title="{{ $pName }}">
                            <x-front.img :path="ProductImage() . $p->Primary_Image" :alt="$pName" width="330" height="330" sizes="(min-width: 992px) 22vw, 46vw" :widths="[320, 480]" />
                            <span class="fw-medium">{{ $pName }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @if ($categories->count())
        <section class="flat-spacing pt-0" aria-labelledby="svc-cats">
            <div class="container">
                <h2 class="h4 mb-16" id="svc-cats">{{ __('Explorez nos catégories') }}</h2>
                <ul class="svc-cats">
                    @foreach ($categories->take(8) as $cat)
                        @php $cName = langConverter($cat->en_Category_Name, $cat->fr_Category_Name) ?: $cat->en_Category_Name; @endphp
                        <li><a href="{{ route('category.product', $cat) }}" class="link" title="{{ $cName }}">{{ $cName }}</a></li>
                    @endforeach
                    <li><a href="{{ route('all.product') }}" class="link fw-medium">{{ __('Tous les produits') }}</a></li>
                </ul>
            </div>
        </section>
    @endif

    @if (count($faqItems))
        <section class="flat-spacing pt-0" aria-labelledby="svc-faq">
            <div class="container">
                <div class="sect-heading type-2 text-center">
                    <h2 class="s-title h3" id="svc-faq">{{ __('Questions fréquentes') }}</h2>
                </div>
                @include('front.partials.faq-accordion', ['faqItems' => $faqItems, 'faqId' => 'svc-faq-list'])
            </div>
        </section>
    @endif

    <section class="flat-spacing pt-0">
        <div class="container">
            <div class="cs-cta cs-cta-lg text-center">
                <h2 class="h3 mb-8">{{ __('Parlons de votre projet') }}</h2>
                <p class="text-body-1 cl-text-2 mb-24">{{ __('Quelle que soit la technique, nous vous accompagnons de la conception à la livraison. Le devis est gratuit.') }}</p>
                <a href="{{ route('contact.us') }}#contact-form" class="tf-btn animate-btn" data-quote-open>{{ __('Demander un devis gratuit') }}</a>
                <a href="{{ route('about.us') }}" class="tf-btn btn-stroke">{{ __('Découvrir Adjia Company') }}</a>
            </div>
        </div>
    </section>
@endsection
