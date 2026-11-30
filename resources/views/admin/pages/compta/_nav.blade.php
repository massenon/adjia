{{-- En-tête commun du module Comptabilité. Variables : $titre, $actif (dashboard|ecritures|depenses|plan|lettrage|rapprochements|rapports|exercices|parametres) --}}
<link rel="stylesheet" href="{{ asset('backend/css/compta.css') }}">
<div class="breadcrumb__content">
    <div class="breadcrumb__content__left">
        <div class="breadcrumb__title"><h2>{{ $titre }}</h2></div>
    </div>
    <div class="breadcrumb__content__right">
        <nav aria-label="Fil d’Ariane">
            <ul class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Accueil</a></li>
                <li class="breadcrumb-item">Comptabilité</li>
                <li class="breadcrumb-item active" aria-current="page">{{ $titre }}</li>
            </ul>
        </nav>
    </div>
</div>
<nav aria-label="Navigation Comptabilité">
    <ul class="cpt-nav">
        @can('compta-voir')
            <li><a href="{{ route('admin.compta.dashboard') }}" @if ($actif === 'dashboard') aria-current="page" @endif>Tableau de bord</a></li>
            <li><a href="{{ route('admin.compta.ecritures.index') }}" @if ($actif === 'ecritures') aria-current="page" @endif>Écritures</a></li>
            <li><a href="{{ route('admin.compta.depenses.index') }}" @if ($actif === 'depenses') aria-current="page" @endif>Dépenses</a></li>
            <li><a href="{{ route('admin.compta.plan.index') }}" @if ($actif === 'plan') aria-current="page" @endif>Plan comptable</a></li>
            <li><a href="{{ route('admin.compta.lettrage.index') }}" @if ($actif === 'lettrage') aria-current="page" @endif>Lettrage</a></li>
            <li><a href="{{ route('admin.compta.rapprochements.index') }}" @if ($actif === 'rapprochements') aria-current="page" @endif>Rapprochement</a></li>
            <li><a href="{{ route('admin.compta.rapports.index') }}" @if ($actif === 'rapports') aria-current="page" @endif>États et exports</a></li>
            <li><a href="{{ route('admin.compta.exercices.index') }}" @if ($actif === 'exercices') aria-current="page" @endif>Exercices</a></li>
        @endcan
        @can('compta-parametrer')
            <li><a href="{{ route('admin.compta.parametres.edit') }}" @if ($actif === 'parametres') aria-current="page" @endif>Paramètres</a></li>
        @endcan
    </ul>
</nav>
@if ($actif !== 'rapports')
    <p class="cpt-mention" role="note"><strong>Générées depuis des factures pro forma.</strong> {{ \App\Support\Facturation\ProForma::BANDEAU_COMPTA }} Une facture pro forma n’est pas une pièce comptable ni fiscale et ne remplace pas la facture normalisée exigée par la réglementation béninoise pour une vente réalisée.</p>
@endif
