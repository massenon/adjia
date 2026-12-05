@extends('front.layouts.master')
@section('title', seo_field('formations', 'title', __('Formations : découpe laser, CNC, gravure, impression et enseignes')))
@section('description', seo_field('formations', 'description', __('Formez-vous dans un vrai atelier de fabrication à Abomey-Calavi : découpe laser CO2, impression UV et grand format, CNC, enseignes, personnalisation d’objets.')))
@section('keywords', seo_field('formations', 'keywords', ''))

@php
    $crumbs = [[__('Accueil'), route('front')], [__('Formations'), null]];
    $ph = config('atelier.photos');
    $wa = app(\App\Http\Services\WhatsappOrderService::class);
    $waLink = $wa->number() ? $wa->link(__('Bonjour ADJIA, je souhaite recevoir le programme de vos formations.')) : null;
    $pedago = [
        ['icon-Eye', __('Démonstration'), __('Le formateur réalise chaque geste devant vous sur la machine.')],
        ['icon-GearSix', __('Pratique guidée'), __('Vous manipulez à votre tour, avec un accompagnement individuel.')],
        ['icon-Ruler', __('Projet personnel'), __('Vous fabriquez une pièce qui vous ressemble et vous l’emportez.')],
        ['icon-CheckCircle1', __('Bilan et attestation'), __('Nous faisons le point ensemble et vous remettons une attestation de fin de formation ADJIA.')],
    ];
    $faqItems = [
        [__('Comment m’inscrire ?'), __('Ouvrez la formation qui vous intéresse et remplissez le formulaire d’inscription, ou écrivez-nous sur WhatsApp. Nous confirmons ensuite la date et les modalités.')],
        [__('Où ont lieu les formations ?'), __('Dans notre atelier d’Abomey-Calavi, sur les machines utilisées au quotidien pour fabriquer les commandes.')],
        [__('Faut-il apporter du matériel ?'), __('Les modalités pratiques de chaque module (matériel, matières d’exercice) sont précisées lors de l’inscription. Écrivez-nous sur WhatsApp pour les connaître avant de vous décider.')],
        [__('Reçoit-on un diplôme ?'), __('Vous recevez une attestation de fin de formation ADJIA. Il ne s’agit pas d’un diplôme ou d’une certification officielle.')],
        [__('Quel est le prix d’une formation ?'), __('Le prix de chaque module est indiqué en FCFA sur sa fiche et dans la liste ci-dessus. Contactez-nous pour une formation en groupe, pour votre équipe ou sur mesure.')],
    ];
@endphp

@section('json_ld')
    @include('front.pages.partials.breadcrumb_ld', ['crumbs' => $crumbs])
    @if ($formations->count())
        @foreach ($formations as $f)
            @include('front.pages.formations.partials.course-ld', ['formation' => $f])
        @endforeach
    @else
        <script type="application/ld+json">
        {!! json_encode([
            '@' . 'context' => 'https://schema.org',
            '@type' => 'WebPage',
            'name' => __('Formations ADJIA'),
            'url' => route('formations.index'),
            'description' => __('Formations pratiques en découpe laser, impression UV, CNC, enseignes et personnalisation dans l’atelier ADJIA.'),
            'isPartOf' => ['@id' => url('/') . '#website'],
            'about' => ['@id' => url('/') . '#organization'],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}
        </script>
    @endif
    @include('front.partials.faq-jsonld', ['faqItems' => $faqItems])
@endsection

@push('head_css')
    <link rel="stylesheet" href="{{ asset('frontend/amerce/css/adjia-pages.css') }}">
@endpush

@section('content')
    {{-- Hero --}}
    <section class="formation-hero flat-spacing-2">
        <div class="container">
            <div class="row align-items-center gy-4">
                <div class="col-lg-6">
                    <nav class="breadcrumbs mb-16" aria-label="{{ __('Fil d’Ariane') }}">
                        <a href="{{ route('front') }}" class="text-caption-01 cl-text-3 link">{{ __('Accueil') }}</a>
                        <i class="icon icon-CaretRightThin cl-text-3" aria-hidden="true"></i>
                        <p class="text-caption-01" aria-current="page">{{ __('Formations') }}</p>
                    </nav>
                    <h1 class="h2 mb-16">{{ __('Apprenez les métiers de l’atelier, sur de vraies machines') }}</h1>
                    <p class="text-body-1 cl-text-2 mb-24">{{ __('Découpe laser CO2, impression UV et grand format, CNC, enseignes, personnalisation d’objets : des formations pratiques, dans l’atelier ADJIA à Abomey-Calavi, en petit groupe.') }}</p>
                    <div class="d-flex flex-wrap gap-12">
                        <a href="#formations" class="tf-btn animate-btn">{{ __('Voir les formations') }}</a>
                        @if ($waLink)
                            <a href="{{ $waLink }}" target="_blank" rel="noopener" class="tf-btn btn-whatsapp" title="{{ __('Écrire à ADJIA sur WhatsApp') }}"><i class="icon-whatsapp-brand" aria-hidden="true"></i>{{ __('Poser une question') }}</a>
                        @endif
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="formation-hero-img">
                        <x-front.img :path="$ph['equipe']['path']" :alt="$ph['equipe']['alt']" width="960" height="1280" sizes="(min-width: 992px) 45vw, 100vw" :widths="[640, 960]" :priority="true" />
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Formations --}}
    <section class="flat-spacing pt-0" id="formations" aria-labelledby="themes-title">
        <div class="container">
            <div class="sect-heading type-2 text-center">
                <h2 class="s-title" id="themes-title">{{ __('Nos formations') }}</h2>
                <p class="s-desc text-body-1 cl-text-2">{{ $formations->count() ? __('Modules de formation alignés sur les savoir-faire de l’atelier, avec durée et prix en FCFA.') : __('Cinq thèmes alignés sur les savoir-faire de l’atelier.') }}</p>
            </div>
            @if ($formations->count())
                <div class="tf-grid-layout sm-col-2 lg-col-3 formation-grid">
                    @foreach ($formations as $f)
                        <article class="formation-card">
                            @if ($f->image && file_exists(public_path('uploaded_files/formations/' . $f->image)))
                                <a href="{{ route('formations.show', $f->slug) }}" class="formation-card-img" tabindex="-1" aria-hidden="true">
                                    <x-front.img :path="'uploaded_files/formations/' . $f->image" :alt="$f->titre" width="640" height="400" sizes="(min-width: 992px) 30vw, 100vw" :widths="[320, 640]" />
                                </a>
                            @endif
                            <div class="formation-card-body">
                                <p class="formation-badge">{{ \App\Models\Formation::NIVEAUX[$f->niveau] ?? ucfirst($f->niveau) }}</p>
                                <h3 class="h5 mb-8"><a href="{{ route('formations.show', $f->slug) }}" class="link">{{ $f->titre }}</a></h3>
                                <p class="cl-text-2 mb-16">{{ $f->resume }}</p>
                                <ul class="formation-facts">
                                    @if ($f->duree())<li><i class="icon-CalendarBlank" aria-hidden="true"></i> {{ $f->duree() }}</li>@endif
                                    @if ($f->effectif_max)<li><i class="icon-Users" aria-hidden="true"></i> {{ __('Jusqu’à :n personnes', ['n' => $f->effectif_max]) }}</li>@endif
                                    <li><i class="icon-Tag" aria-hidden="true"></i> {{ __('Prix :') }} <strong>{{ $f->prixAffiche() ?? __('Sur demande') }}</strong></li>
                                </ul>
                                <a href="{{ route('formations.show', $f->slug) }}" class="tf-btn btn-stroke" title="{{ __('Programme de la formation :t', ['t' => $f->titre]) }}">{{ __('Voir le programme') }}</a>
                            </div>
                        </article>
                    @endforeach
                </div>
            @else
                <div class="tf-grid-layout sm-col-2 lg-col-3 formation-grid">
                    @foreach ([
                        [__('Découpe et gravure laser CO2'), __('Préparer un fichier, régler la machine, découper et graver.')],
                        [__('Impression UV et grand format'), __('Préparer les visuels, choisir les supports, imprimer.')],
                        [__('Découpe et fraisage CNC'), __('Tracés, outils, fixation des pièces, reliefs et finitions.')],
                        [__('Conception et fabrication d’enseignes'), __('Du dessin à la pose : matériaux, assemblage, éclairage.')],
                        [__('Personnalisation d’objets et trophées'), __('Graver et imprimer pour créer des objets personnalisés.')],
                    ] as [$t, $d])
                        <article class="formation-card">
                            <div class="formation-card-body">
                                <h3 class="h5 mb-8">{{ $t }}</h3>
                                <p class="cl-text-2 mb-16">{{ $d }}</p>
                                <a href="{{ route('contact.us') }}" class="tf-btn btn-stroke">{{ __('Demander le programme') }}</a>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    {{-- Bonus offerts avec tous les modules (lus sur les formations publiées) --}}
    @php($bonusCommun = \App\Models\Formation::lignes($formations->first(fn ($f) => trim((string) $f->bonus) !== '')?->bonus))
    @if ($bonusCommun)
        <section class="flat-spacing pt-0" aria-labelledby="bonus-title">
            <div class="container">
                <div class="cs-cta cs-cta-lg">
                    <h2 class="h4 mb-16" id="bonus-title">{{ __('Bonus offerts pour tous les modules') }}</h2>
                    <ul class="adjia-checks mb-0">@foreach ($bonusCommun as $b)<li>{{ $b }}</li>@endforeach</ul>
                </div>
            </div>
        </section>
    @endif

    {{-- Pourquoi un vrai atelier --}}
    <section class="flat-spacing pt-0" aria-labelledby="why-title">
        <div class="container">
            <div class="row align-items-center gy-4">
                <div class="col-lg-6">
                    <h2 class="s-title mb-16" id="why-title">{{ __('Pourquoi se former dans un vrai atelier ?') }}</h2>
                    <ul class="adjia-checks mb-24">
                        <li>{{ __('Vous apprenez sur les machines qui produisent de vraies commandes.') }}</li>
                        <li>{{ __('Les gestes sont montrés puis refaits par vous, en petit groupe.') }}</li>
                        <li>{{ __('Vous voyez toute la chaîne : conception, fabrication, finition et pose.') }}</li>
                        <li>{{ __('Vous repartez avec la pièce que vous avez fabriquée.') }}</li>
                    </ul>
                    <div class="formation-photos">
                        <x-front.img :path="$ph['lettres']['path']" :alt="$ph['lettres']['alt']" width="960" height="1280" sizes="(min-width: 992px) 20vw, 45vw" :widths="[320, 480]" />
                        <x-front.img :path="$ph['decoupe']['path']" :alt="$ph['decoupe']['alt']" width="960" height="1280" sizes="(min-width: 992px) 20vw, 45vw" :widths="[320, 480]" />
                    </div>
                </div>
                <div class="col-lg-5 offset-lg-1">
                    @include('front.partials.atelier-video', ['key' => '02'])
                </div>
            </div>
        </div>
    </section>

    {{-- Déroulé pédagogique --}}
    <section class="flat-spacing pt-0" aria-labelledby="pedago-title">
        <div class="container">
            <div class="sect-heading type-2 text-center">
                <h2 class="s-title" id="pedago-title">{{ __('Le déroulé d’une formation') }}</h2>
            </div>
            <ol class="adjia-steps">
                @foreach ($pedago as $n => [$icon, $t, $d])
                    <li class="adjia-step">
                        <span class="adjia-step-num" aria-hidden="true">{{ $n + 1 }}</span>
                        <span class="icon adjia-step-icon" aria-hidden="true"><i class="{{ $icon }}"></i></span>
                        <h3 class="h5 mb-8">{{ $t }}</h3>
                        <p class="cl-text-2">{{ $d }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- FAQ --}}
    <section class="flat-spacing pt-0" aria-labelledby="faq-form-title">
        <div class="container">
            <div class="row gy-4">
                <div class="col-lg-4">
                    <h2 class="s-title mb-16" id="faq-form-title">{{ __('Questions fréquentes') }}</h2>
                    <p class="text-body-1 cl-text-2">{{ __('Tout ce qu’il faut savoir avant de vous inscrire.') }}</p>
                </div>
                <div class="col-lg-8">
                    @include('front.partials.faq-accordion', ['faqItems' => $faqItems, 'faqId' => 'faq-formations'])
                </div>
            </div>
        </div>
    </section>

    {{-- CTA --}}
    <section class="flat-spacing pt-0">
        <div class="container">
            <div class="cs-cta cs-cta-lg text-center">
                <h2 class="h3 mb-8">{{ __('Une formation sur mesure pour votre équipe ?') }}</h2>
                <p class="cl-text-2 mb-24">{{ __('Dites-nous votre besoin : nous adaptons le programme, les dates et le lieu.') }}</p>
                <a href="{{ route('contact.us') }}" class="tf-btn animate-btn">{{ __('Nous contacter') }}</a>
                @if ($waLink)
                    <a href="{{ $waLink }}" target="_blank" rel="noopener" class="tf-btn btn-whatsapp" title="{{ __('Écrire à ADJIA sur WhatsApp') }}"><i class="icon-whatsapp-brand" aria-hidden="true"></i>{{ __('WhatsApp') }}</a>
                @endif
            </div>
        </div>
    </section>
@endsection
