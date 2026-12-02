@extends('front.layouts.master')
@section('title', seo_field('faq', 'title', __('Aide et questions fréquentes')))
@section('description', seo_field('faq', 'description', __('Devis, formats de fichiers, délais de production, livraison et retours : toutes les réponses aux questions fréquentes sur nos services d’impression, de découpe laser et de gravure.')))
@section('keywords', $keywords ?? '')

@php
    $crumbs = [[__('Accueil'), route('front')], [__('Service client'), route('faq')], [__('Aide & FAQ'), null]];
    $faqItems = [];
    foreach ($faqs as $fq) {
        $q = trim(langConverter($fq->question, $fq->question_fr) ?: $fq->question);
        $a = trim(langConverter($fq->answer, $fq->answer_fr) ?: $fq->answer);
        if ($q !== '' && $a !== '') {
            $faqItems[] = [$q, $a];
        }
    }
    if (!count($faqItems)) {
        $faqItems = [
            [__('Comment obtenir un devis ?'), __('Décrivez votre projet via le formulaire de contact : matière, dimensions, quantité et fichier si vous en avez un. Nous vous répondons avec un devis détaillé.')],
            [__('Quels formats de fichiers acceptez-vous ?'), __('Pour l’impression : PDF, AI, EPS, PNG ou JPG haute définition. Pour la découpe et la gravure : DXF, SVG ou AI en vectoriel.')],
            [__('Quels sont vos délais de production ?'), __('Ils dépendent de la technique et de la quantité. Le délai est précisé sur votre devis avant toute validation.')],
            [__('Livrez-vous partout ?'), __('Oui, nous livrons selon les zones et tarifs indiqués dans la page Livraison et retours.')],
        ];
    }
@endphp

@section('json_ld')
    @include('front.pages.partials.breadcrumb_ld', ['crumbs' => $crumbs])
    <script type="application/ld+json">
    {!! json_encode([
        '@' . 'context' => 'https://schema.org',
        '@type' => 'FAQPage',
        'mainEntity' => array_map(fn ($f) => [
            '@type' => 'Question',
            'name' => $f[0],
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => strip_tags($f[1])],
        ], $faqItems),
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}
    </script>
@endsection

@push('head_css')
    <link rel="stylesheet" href="{{ asset('frontend/amerce/css/adjia-pages.css') }}">
@endpush

@section('content')
    @include('front.pages.partials.page_title', ['crumbs' => $crumbs, 'h1' => __('Aide et questions fréquentes'), 'lead' => __('Une réponse rapide à vos questions sur nos devis, nos délais et nos services.')])

    <section class="flat-spacing">
        <div class="container">
            <div class="row gy-5">
                <div class="col-lg-3">@include('front.pages.partials.customer_menu')</div>
                <div class="col-lg-9">
                    <h2 class="h4 mb-16">{{ __('Questions fréquentes') }}</h2>
                    <div class="faq-accessible" id="faq-list">
                        @foreach ($faqItems as $i => $f)
                            <div class="accordion-faq">
                                <h3 class="faq-q h6 mb-0">
                                    <button type="button" class="accordion-title {{ $i ? 'collapsed' : '' }}" data-bs-toggle="collapse"
                                        data-bs-target="#faq-a-{{ $i }}" aria-expanded="{{ $i ? 'false' : 'true' }}"
                                        aria-controls="faq-a-{{ $i }}" id="faq-q-{{ $i }}">
                                        <span class="text">{{ $f[0] }}</span>
                                        <span class="icon" aria-hidden="true"><span class="ic-accordion-custom"></span></span>
                                    </button>
                                </h3>
                                <div id="faq-a-{{ $i }}" class="collapse {{ $i ? '' : 'show' }}" role="region"
                                    aria-labelledby="faq-q-{{ $i }}" data-bs-parent="#faq-list">
                                    <div class="accordion-body">
                                        <p class="cl-text-2">{{ $f[1] }}</p>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="cs-cta mt-5">
                        <h2 class="h5 mb-8">{{ __('Vous n’avez pas trouvé votre réponse ?') }}</h2>
                        <p class="cl-text-2 mb-16">{{ __('Notre équipe vous répond rapidement par e-mail, téléphone ou WhatsApp.') }}</p>
                        <a href="{{ route('contact.us') }}" class="tf-btn animate-btn" data-quote-open>{{ __('Demander un devis') }}</a>
                        <a href="{{ route('services') }}" class="tf-btn btn-stroke">{{ __('Voir nos services') }}</a>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
