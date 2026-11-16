@extends('front.layouts.master')
@section('title', seo_field('contact', 'title', __('Contact et demande de devis')))
@section('description', seo_field('contact', 'description', __('Contactez Adjia Company pour un devis : impression grand format, découpe laser CO2, CNC, gravure et décoration 3D personnalisée. Réponse rapide par téléphone, WhatsApp ou e-mail.')))
@section('keywords', $keywords ?? '')

@php
    $crumbs = [[__('Accueil'), route('front')], [__('Contact'), null]];
    $phone = $allsettings['call_us'] ?? '';
    $tel = preg_replace('/[^0-9+]/', '', $phone);
    $waNumber = ltrim(preg_replace('/\D/', '', $phone), '0');
    $mail = $allsettings['email'] ?? '';
    $addr = trim(($allsettings['address'] ?? '') . ' ' . ($allsettings['state'] ?? '') . ' ' . ($allsettings['country'] ?? ''));
    $waText = rawurlencode(__('Bonjour Adjia Company, je souhaite un devis pour : '));
@endphp

@section('json_ld')
    @include('front.pages.partials.breadcrumb_ld', ['crumbs' => $crumbs])
    <script type="application/ld+json">
    {!! json_encode([
        '@context' => 'https://schema.org',
        '@type' => 'ContactPage',
        'name' => __('Contact et demande de devis'),
        'url' => route('contact.us'),
        'mainEntity' => array_filter([
            '@type' => 'Organization',
            'name' => $allsettings['app_title'] ?? config('app.name'),
            'telephone' => $phone ?: null,
            'email' => $mail ?: null,
            'address' => $addr ?: null,
            'contactPoint' => array_filter([
                '@type' => 'ContactPoint',
                'contactType' => 'customer service',
                'telephone' => $phone ?: null,
                'email' => $mail ?: null,
                'availableLanguage' => ['French', 'English'],
            ]),
        ]),
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}
    </script>
@endsection

@push('head_css')
    <link rel="stylesheet" href="{{ asset('frontend/amerce/css/adjia-pages.css') }}">
@endpush

@section('content')
    @include('front.pages.partials.page_title', ['crumbs' => $crumbs, 'h1' => __('Contactez-nous'), 'lead' => __('Un projet d’impression, de découpe ou de gravure ? Décrivez-le nous, nous vous envoyons un devis.')])

    <section class="section-contact flat-spacing">
        <div class="container">
            <div class="row gy-5 flex-wrap-reverse">
                <div class="col-md-6">
                    <div class="col-left">
                        <div class="heading d-grid gap-8">
                            <h2 class="h4">{{ __('Nos coordonnées') }}</h2>
                            <p class="cl-text-2">{{ __('Choisissez le canal qui vous convient, nous répondons rapidement.') }}</p>
                        </div>
                        <div class="grid-info tf-grid-layout sm-col-2">
                            @if ($phone)
                                <div class="d-grid gap-8">
                                    <h3 class="h6">{{ __('Téléphone') }}</h3>
                                    <p><a href="tel:{{ $tel }}" class="cl-text-2 link">{{ $phone }}</a></p>
                                </div>
                            @endif
                            @if ($mail)
                                <div class="d-grid gap-8">
                                    <h3 class="h6">{{ __('E-mail') }}</h3>
                                    <p><a href="mailto:{{ $mail }}" class="cl-text-2 link">{{ $mail }}</a></p>
                                </div>
                            @endif
                            @if ($addr)
                                <div class="wd-full d-grid gap-8">
                                    <h3 class="h6">{{ __('Adresse') }}</h3>
                                    <p><a href="https://www.google.com/maps/search/?api=1&query={{ urlencode($addr) }}" target="_blank" rel="noopener" class="cl-text-2 link" title="{{ __('Voir l’adresse sur la carte') }}">{{ $addr }}</a></p>
                                </div>
                            @endif
                        </div>
                        @if ($waNumber)
                            <a href="https://wa.me/{{ $waNumber }}?text={{ $waText }}" target="_blank" rel="noopener"
                                class="tf-btn animate-btn btn-whatsapp mt-4" title="{{ __('Écrire sur WhatsApp') }}">
                                <i class="icon icon-Headset" aria-hidden="true"></i> {{ __('Écrire sur WhatsApp') }}
                            </a>
                        @endif

                        <div class="contact-links mt-5">
                            <h3 class="h6 mb-8">{{ __('Avant de nous écrire') }}</h3>
                            <ul class="tf-list vertical gap-8">
                                <li><a href="{{ route('services') }}" class="link-underline link">{{ __('Découvrir nos services et techniques') }}</a></li>
                                <li><a href="{{ route('all.product') }}" class="link-underline link">{{ __('Parcourir nos produits personnalisables') }}</a></li>
                                <li><a href="{{ route('faq') }}" class="link-underline link">{{ __('Consulter l’aide et la FAQ') }}</a></li>
                                <li><a href="{{ route('shipping.return') }}" class="link-underline link">{{ __('Livraison et retours') }}</a></li>
                            </ul>
                        </div>
                    </div>
                </div>
                <div class="col-md-6" id="contact-form">
                    <h2 class="h4 mb-8">{{ __('Envoyez-nous un message') }}</h2>
                    <p class="mb-24 cl-text-2">{{ __('Indiquez la matière, les dimensions et la quantité souhaitées pour un devis précis.') }}</p>
                    <form class="form-get" method="post" action="{{ route('contact.us.store') }}" novalidate>
                        @csrf
                        <div class="form-content">
                            <div class="tf-grid-layout sm-col-2">
                                <fieldset class="tf-field">
                                    <label for="firstname" class="tf-lable fw-medium">{{ __('Prénom') }} <span class="text-primary" aria-hidden="true">*</span></label>
                                    <input type="text" id="firstname" name="firstname" value="{{ old('firstname') }}" autocomplete="given-name" required
                                        @error('firstname') aria-invalid="true" aria-describedby="err-firstname" @enderror>
                                    @error('firstname')<p class="field-error" id="err-firstname" role="alert">{{ $message }}</p>@enderror
                                </fieldset>
                                <fieldset class="tf-field">
                                    <label for="lastname" class="tf-lable fw-medium">{{ __('Nom') }} <span class="text-primary" aria-hidden="true">*</span></label>
                                    <input type="text" id="lastname" name="lastname" value="{{ old('lastname') }}" autocomplete="family-name" required
                                        @error('lastname') aria-invalid="true" aria-describedby="err-lastname" @enderror>
                                    @error('lastname')<p class="field-error" id="err-lastname" role="alert">{{ $message }}</p>@enderror
                                </fieldset>
                                <fieldset class="tf-field">
                                    <label for="email" class="tf-lable fw-medium">{{ __('E-mail') }} <span class="text-primary" aria-hidden="true">*</span></label>
                                    <input type="email" id="email" name="email" value="{{ old('email') }}" autocomplete="email" required
                                        @error('email') aria-invalid="true" aria-describedby="err-email" @enderror>
                                    @error('email')<p class="field-error" id="err-email" role="alert">{{ $message }}</p>@enderror
                                </fieldset>
                                <fieldset class="tf-field">
                                    <label for="contact_number" class="tf-lable fw-medium">{{ __('Téléphone') }} <span class="text-primary" aria-hidden="true">*</span></label>
                                    <input type="tel" id="contact_number" name="contact_number" value="{{ old('contact_number') }}" autocomplete="tel" required
                                        @error('contact_number') aria-invalid="true" aria-describedby="err-contact_number" @enderror>
                                    @error('contact_number')<p class="field-error" id="err-contact_number" role="alert">{{ $message }}</p>@enderror
                                </fieldset>
                            </div>
                            <fieldset class="tf-field">
                                <label for="message" class="tf-lable fw-medium">{{ __('Votre message') }} <span class="text-primary" aria-hidden="true">*</span></label>
                                <textarea id="message" name="message" rows="5" required
                                    @error('message') aria-invalid="true" aria-describedby="err-message" @enderror>{{ old('message') }}</textarea>
                                @error('message')<p class="field-error" id="err-message" role="alert">{{ $message }}</p>@enderror
                            </fieldset>
                            {{-- Piege anti-spam (masque aux utilisateurs) --}}
                            <div class="hp-field" aria-hidden="true">
                                <label for="website">{{ __('Ne pas remplir ce champ') }}</label>
                                <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
                            </div>
                        </div>
                        <button type="submit" class="tf-btn animate-btn">{{ __('Envoyer le message') }}</button>
                    </form>
                </div>
            </div>
        </div>
    </section>
@endsection

@if ($errors->any())
    @push('post_script')
        <script>
            (function () {
                var f = document.getElementById('contact-form');
                if (f && f.scrollIntoView) { f.scrollIntoView({ behavior: 'smooth', block: 'start' }); }
                var first = document.querySelector('#contact-form [aria-invalid="true"]');
                if (first) { first.focus({ preventScroll: true }); }
            })();
        </script>
    @endpush
@endif
