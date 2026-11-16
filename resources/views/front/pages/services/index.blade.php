@extends('front.layouts.master')
@section('title', seo_field('services', 'title', __('Nos services : impression, découpe laser CO2, CNC et gravure')))
@section('description', seo_field('services', 'description', __('Impression grand format, 3D et UV, impression à la demande, découpe laser CO2, découpe CNC, gravure et marquage : découvrez les services d’Adjia Company et demandez votre devis.')))
@section('keywords', __('impression grand format, impression UV, impression 3D, impression à la demande, découpe laser CO2, découpe CNC, gravure, marquage, personnalisation'))

@php
    $crumbs = [[__('Accueil'), route('front')], [__('Nos services'), null]];
    $services = [
        [
            'id' => 'impression',
            'icon' => 'icon-Layout',
            'name' => __('Impression grand format, 3D et UV'),
            'intro' => __('De l’affiche grand format à l’objet imprimé en relief, nous reproduisons vos visuels avec précision sur de nombreux supports.'),
            'points' => [__('Impression numérique grand format sur bâche, vinyle et panneaux'), __('Impression UV directe sur supports rigides'), __('Impression 3D de pièces, maquettes et prototypes')],
            'ideal' => __('Enseignes, affichage, décoration d’intérieur, maquettes, objets personnalisés.'),
        ],
        [
            'id' => 'impression-a-la-demande',
            'icon' => 'icon-Package',
            'name' => __('Impression à la demande'),
            'intro' => __('Produisez uniquement ce dont vous avez besoin : un article unique ou une petite série, personnalisé à votre image.'),
            'points' => [__('Personnalisation à l’unité ou en petites séries'), __('Visuels, logos, textes et motifs sur mesure'), __('Idéal pour tester un produit ou offrir un cadeau unique')],
            'ideal' => __('Cadeaux personnalisés, merchandising, événements, lancement de produits.'),
        ],
        [
            'id' => 'decoupe-laser-co2',
            'icon' => 'icon-Lightning',
            'name' => __('Service de découpe au laser CO2'),
            'intro' => __('Le laser CO2 découpe avec netteté des formes complexes dans les matériaux non métalliques, avec des finitions propres.'),
            'points' => [__('Découpe de formes précises à partir de votre fichier vectoriel'), __('Matériaux courants : bois, MDF, contreplaqué, acrylique, carton, cuir'), __('Prototypes comme séries répétables')],
            'ideal' => __('Décoration murale, lettres et logos, objets de table, maquettes, packaging.'),
        ],
        [
            'id' => 'decoupe-cnc',
            'icon' => 'icon-GearSix',
            'name' => __('Service de découpe CNC'),
            'intro' => __('La fraiseuse CNC taille, creuse et découpe des pièces plus épaisses avec régularité, du motif décoratif à la pièce fonctionnelle.'),
            'points' => [__('Découpe et fraisage de panneaux et plaques épaisses'), __('Reliefs, gravures profondes et pièces sur mesure'), __('Précision constante d’une pièce à l’autre')],
            'ideal' => __('Enseignes en relief, mobilier, pièces d’agencement, décors volumétriques.'),
        ],
        [
            'id' => 'gravure-marquage',
            'icon' => 'icon-NotePencil',
            'name' => __('Service de gravure et de marquage'),
            'intro' => __('Marquez durablement un nom, un logo ou un motif sur vos objets pour un rendu élégant et personnel.'),
            'points' => [__('Gravure de logos, textes et motifs'), __('Marquage durable de pièces et d’objets'), __('Personnalisation de trophées, plaques et accessoires')],
            'ideal' => __('Plaques signalétiques, trophées, objets promotionnels, cadeaux d’entreprise.'),
        ],
    ];
    $steps = [
        [__('Votre demande'), __('Décrivez votre projet : usage, matière, dimensions, quantité et fichier si vous en avez un.')],
        [__('Devis détaillé'), __('Nous étudions la faisabilité et vous envoyons une proposition claire.')],
        [__('Fabrication'), __('Après votre validation, nous produisons votre commande avec soin.')],
        [__('Livraison'), __('Votre commande est contrôlée puis livrée ou mise à disposition.')],
    ];
@endphp

@section('json_ld')
    @include('front.pages.partials.breadcrumb_ld', ['crumbs' => $crumbs])
    <script type="application/ld+json">
    {!! json_encode([
        '@context' => 'https://schema.org',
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
                'provider' => ['@type' => 'Organization', 'name' => $allsettings['app_title'] ?? config('app.name'), 'url' => url('/')],
            ],
        ], $services, array_keys($services)),
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}
    </script>
@endsection

@push('head_css')
    <link rel="stylesheet" href="{{ asset('frontend/amerce/css/adjia-pages.css') }}">
@endpush

@section('content')
    @include('front.pages.partials.page_title', ['crumbs' => $crumbs, 'h1' => __('Nos services'), 'lead' => __('Impression, découpe, gravure : cinq savoir-faire pour donner forme à vos projets de décoration et de personnalisation.')])

    <section class="flat-spacing pb-0">
        <div class="container">
            <div class="row align-items-center gy-4">
                <div class="col-md-5">
                    <div class="services-hero-img">
                        <img loading="lazy" width="360" height="540" src="{{ asset('uploaded_files/about_us_page/charpentier-male-coupant-du-bois_274679-32924.jpg') }}"
                            alt="{{ __('Artisan travaillant une pièce de bois sur une machine d’atelier') }}" title="{{ __('Notre atelier de fabrication') }}">
                    </div>
                </div>
                <div class="col-md-7">
                    <h2 class="h3 mb-16">{{ __('Un atelier, plusieurs techniques, un seul interlocuteur') }}</h2>
                    <p class="text-body-1 cl-text-2 mb-16">{{ __('Adjia Company réunit l’impression numérique, la découpe laser CO2, la CNC et la gravure. Vous gagnez du temps : un seul devis pour des projets qui combinent plusieurs techniques.') }}</p>
                    <ul class="services-jump tf-list vertical gap-8">
                        @foreach ($services as $s)
                            <li><a href="#{{ $s['id'] }}" class="link-underline link fw-medium">{{ $s['name'] }}</a></li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    </section>

    <section class="flat-spacing" aria-label="{{ __('Détail de nos services') }}">
        <div class="container">
            <div class="services-list">
                @foreach ($services as $i => $s)
                    <article class="service-row" id="{{ $s['id'] }}">
                        <div class="service-row-head">
                            <span class="service-num" aria-hidden="true">{{ sprintf('%02d', $i + 1) }}</span>
                            <i class="icon {{ $s['icon'] }} service-ico" aria-hidden="true"></i>
                        </div>
                        <div class="service-row-body">
                            <h2 class="h4 mb-8">{{ $s['name'] }}</h2>
                            <p class="text-body-1 cl-text-2 mb-16">{{ $s['intro'] }}</p>
                            <ul class="service-points">
                                @foreach ($s['points'] as $p)
                                    <li><i class="icon icon-CheckCircle1" aria-hidden="true"></i><span>{{ $p }}</span></li>
                                @endforeach
                            </ul>
                            <p class="cl-text-2 mt-16"><strong>{{ __('Idéal pour :') }}</strong> {{ $s['ideal'] }}</p>
                            <div class="d-flex flex-wrap gap-12 mt-16">
                                <a href="{{ route('contact.us') }}#contact-form" class="tf-btn animate-btn" title="{{ __('Demander un devis pour') }} {{ $s['name'] }}">{{ __('Demander un devis') }}</a>
                                <a href="{{ route('all.product') }}" class="tf-btn btn-stroke" title="{{ __('Voir nos produits personnalisables') }}">{{ __('Voir nos produits') }}</a>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <section class="flat-spacing pt-0">
        <div class="container">
            <div class="sect-heading type-2 text-center">
                <h2 class="s-title h3">{{ __('Comment ça marche') }}</h2>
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

    @if ($categories->count())
        <section class="flat-spacing pt-0" aria-labelledby="svc-cats">
            <div class="container">
                <h2 class="h4 mb-16" id="svc-cats">{{ __('Explorez nos catégories') }}</h2>
                <ul class="svc-cats">
                    @foreach ($categories as $cat)
                        @php $cName = langConverter($cat->en_Category_Name, $cat->fr_Category_Name) ?: $cat->en_Category_Name; @endphp
                        <li><a href="{{ route('category.product', $cat->id) }}" class="link" title="{{ $cName }}">{{ $cName }}</a></li>
                    @endforeach
                    <li><a href="{{ route('all.product') }}" class="link fw-medium">{{ __('Tous les produits') }}</a></li>
                </ul>
            </div>
        </section>
    @endif

    <section class="flat-spacing pt-0">
        <div class="container">
            <div class="cs-cta cs-cta-lg text-center">
                <h2 class="h3 mb-8">{{ __('Parlons de votre projet') }}</h2>
                <p class="text-body-1 cl-text-2 mb-24">{{ __('Quelle que soit la technique, nous vous accompagnons de la conception à la livraison.') }}</p>
                <a href="{{ route('contact.us') }}#contact-form" class="tf-btn animate-btn">{{ __('Demander un devis') }}</a>
                <a href="{{ route('about.us') }}" class="tf-btn btn-stroke">{{ __('Découvrir Adjia Company') }}</a>
            </div>
        </div>
    </section>
@endsection
