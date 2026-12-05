@extends('front.layouts.master')
@php
    use App\Models\Formation;
    $crumbs = [[__('Accueil'), route('front')], [__('Formations'), route('formations.index')], [\Illuminate\Support\Str::limit($formation->titre, 60), null]];
    $objectifs = Formation::lignes($formation->objectifs);
    $programme = Formation::lignes($formation->programme);
    $materiel = Formation::lignes($formation->materiel_fourni);
    $bonus = Formation::lignes($formation->bonus);
    $sessions = $formation->sessionsOuvertes();
    $faqItems = $formation->faqs->map(fn ($q) => [$q->question, $q->reponse])->all();
    $hasImg = $formation->image && file_exists(public_path('uploaded_files/formations/' . $formation->image));
    $wa = app(\App\Http\Services\WhatsappOrderService::class);
    $waLink = $wa->number() ? $wa->link(__('Bonjour ADJIA, je souhaite des informations sur la formation « :t ».', ['t' => $formation->titre])) : null;
@endphp
@section('title', $formation->titre . ' : formation ADJIA')
@section('description', \Illuminate\Support\Str::limit(trim((string) $formation->resume) ?: $formation->titre, 160, ''))
@section('canonical', route('formations.show', $formation->slug))
@if ($hasImg)
    @section('og_image', asset('uploaded_files/formations/' . $formation->image))
@endif

@section('json_ld')
    @include('front.pages.partials.breadcrumb_ld', ['crumbs' => $crumbs])
    @include('front.pages.formations.partials.course-ld', ['formation' => $formation])
    @if ($faqItems)
        @include('front.partials.faq-jsonld', ['faqItems' => $faqItems])
    @endif
@endsection

@push('head_css')
    <link rel="stylesheet" href="{{ asset('frontend/amerce/css/adjia-pages.css') }}">
@endpush

@section('content')
    @include('front.pages.partials.page_title', ['crumbs' => $crumbs, 'h1' => $formation->titre, 'lead' => $formation->resume])

    <section class="flat-spacing">
        <div class="container">
            <div class="row gy-5">
                <div class="col-lg-8">
                    @if ($hasImg)
                        <div class="formation-cover mb-24">
                            <x-front.img :path="'uploaded_files/formations/' . $formation->image" :alt="$formation->titre" width="1280" height="720" sizes="(min-width: 992px) 60vw, 100vw" :widths="[640, 960, 1280]" :priority="true" />
                        </div>
                    @endif

                    @if ($objectifs)
                        <h2 class="h4 mb-16">{{ __('Objectifs') }}</h2>
                        <ul class="adjia-checks mb-32">@foreach ($objectifs as $o)<li>{{ $o }}</li>@endforeach</ul>
                    @endif

                    <div class="row gy-3 mb-32">
                        @if ($formation->public_vise)
                            <div class="col-md-6"><h2 class="h5 mb-8">{{ __('Public visé') }}</h2><p class="cl-text-2">{{ $formation->public_vise }}</p></div>
                        @endif
                        @if ($formation->prerequis)
                            <div class="col-md-6"><h2 class="h5 mb-8">{{ __('Prérequis') }}</h2><p class="cl-text-2">{{ $formation->prerequis }}</p></div>
                        @endif
                    </div>

                    @if ($programme)
                        <h2 class="h4 mb-16">{{ __('Programme détaillé') }}</h2>
                        <ol class="formation-programme mb-32">@foreach ($programme as $p)<li>{{ $p }}</li>@endforeach</ol>
                    @endif

                    @if ($bonus)
                        <h2 class="h4 mb-16">{{ __('Bonus offerts') }}</h2>
                        <ul class="adjia-checks mb-32">@foreach ($bonus as $b)<li>{{ $b }}</li>@endforeach</ul>
                    @endif

                    @if ($materiel)
                        <h2 class="h4 mb-16">{{ __('Matériel fourni') }}</h2>
                        <ul class="adjia-checks mb-32">@foreach ($materiel as $m)<li>{{ $m }}</li>@endforeach</ul>
                    @endif

                    @if ($faqItems)
                        <h2 class="h4 mb-16">{{ __('Questions sur cette formation') }}</h2>
                        <div class="mb-32">@include('front.partials.faq-accordion', ['faqItems' => $faqItems, 'faqId' => 'faq-formation'])</div>
                    @endif

                    @include('front.pages.formations.partials.inscription', ['formation' => $formation])
                </div>

                <aside class="col-lg-4" aria-label="{{ __('Informations pratiques') }}">
                    <div class="blog-sidebar sticky-top formation-infos">
                        <h2 class="h5 mb-16">{{ __('En bref') }}</h2>
                        <dl class="formation-dl">
                            <dt>{{ __('Niveau') }}</dt><dd>{{ Formation::NIVEAUX[$formation->niveau] ?? ucfirst($formation->niveau) }}</dd>
                            @if ($formation->duree())<dt>{{ __('Durée') }}</dt><dd>{{ $formation->duree() }}</dd>@endif
                            @if ($formation->effectif_max)<dt>{{ __('Effectif') }}</dt><dd>{{ __('Jusqu’à :n personnes', ['n' => $formation->effectif_max]) }}</dd>@endif
                            @if ($formation->lieu)<dt>{{ __('Lieu') }}</dt><dd>{{ $formation->lieu }}</dd>@endif
                            @if ($formation->livrable)<dt>{{ __('Livrable') }}</dt><dd>{{ $formation->livrable }}</dd>@endif
                            <dt>{{ __('Prix') }}</dt><dd class="fw-semibold text-primary">{{ $formation->prixAffiche() ?? __('Sur demande') }}</dd>
                        </dl>
                        <h3 class="h6 mb-8">{{ __('Prochaines sessions') }}</h3>
                        @if ($sessions->count())
                            <ul class="formation-sessions">
                                @foreach ($sessions as $s)
                                    <li><time datetime="{{ $s->date_debut->toDateString() }}">{{ $s->date_debut->locale(app()->getLocale())->translatedFormat('j F Y') }}</time>@if ($s->places) <span class="cl-text-2">· {{ $s->places }} {{ __('places') }}</span>@endif</li>
                                @endforeach
                            </ul>
                        @else
                            <p class="cl-text-2 mb-16">{{ __('Aucune date programmée pour le moment : inscrivez-vous, nous vous proposons une date.') }}</p>
                        @endif
                        <a href="#inscription" class="tf-btn animate-btn w-100 mb-8">{{ __('Je m’inscris') }}</a>
                        @if ($waLink)
                            <a href="{{ $waLink }}" target="_blank" rel="noopener" class="tf-btn btn-whatsapp w-100" title="{{ __('Écrire à ADJIA sur WhatsApp') }}"><i class="icon-whatsapp-brand" aria-hidden="true"></i>{{ __('Poser une question') }}</a>
                        @endif
                    </div>
                </aside>
            </div>
        </div>
    </section>

    @if ($autres->count())
        <section class="flat-spacing pt-0" aria-labelledby="autres-title">
            <div class="container">
                <h2 class="h4 mb-16" id="autres-title">{{ __('Autres formations') }}</h2>
                <div class="tf-grid-layout sm-col-2 lg-col-3 formation-grid">
                    @foreach ($autres as $f)
                        <article class="formation-card">
                            <div class="formation-card-body">
                                <p class="formation-badge">{{ Formation::NIVEAUX[$f->niveau] ?? ucfirst($f->niveau) }}</p>
                                <h3 class="h5 mb-8"><a href="{{ route('formations.show', $f->slug) }}" class="link">{{ $f->titre }}</a></h3>
                                <p class="cl-text-2">{{ $f->resume }}</p>
                                <p class="fw-semibold text-primary mb-0">{{ $f->prixAffiche() ?? __('Sur demande') }}</p>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @endif
@endsection
