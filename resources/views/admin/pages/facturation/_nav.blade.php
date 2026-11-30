{{-- En-tête commun du module Facturation. Variables : $titre, $actif (dashboard|devis|factures|avoirs|parametres) --}}
<link rel="stylesheet" href="{{ asset('backend/css/facturation.css') }}">
<div class="breadcrumb__content">
    <div class="breadcrumb__content__left">
        <div class="breadcrumb__title"><h2>{{ $titre }}</h2></div>
    </div>
    <div class="breadcrumb__content__right">
        <nav aria-label="Fil d’Ariane">
            <ul class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Accueil</a></li>
                <li class="breadcrumb-item">Facturation</li>
                <li class="breadcrumb-item active" aria-current="page">{{ $titre }}</li>
            </ul>
        </nav>
    </div>
</div>
<nav aria-label="Navigation Facturation">
    <ul class="fact-nav">
        @can('facturation-dashboard')
            <li><a href="{{ route('admin.facturation.dashboard') }}" @if ($actif === 'dashboard') aria-current="page" @endif>Tableau de bord</a></li>
        @endcan
        @can('facturation-list')
            <li><a href="{{ route('admin.facturation.documents.index', 'devis') }}" @if ($actif === 'devis') aria-current="page" @endif>Devis</a></li>
            <li><a href="{{ route('admin.facturation.documents.index', 'factures') }}" @if ($actif === 'factures') aria-current="page" @endif>Factures pro forma</a></li>
            <li><a href="{{ route('admin.facturation.documents.index', 'avoirs') }}" @if ($actif === 'avoirs') aria-current="page" @endif>Avoirs</a></li>
        @endcan
        @can('facturation-settings')
            <li><a href="{{ route('admin.facturation.parametres.edit') }}" @if ($actif === 'parametres') aria-current="page" @endif>Paramètres</a></li>
        @endcan
    </ul>
</nav>
<div class="adm-alert my-3" role="note"><i class="fas fa-triangle-exclamation" aria-hidden="true"></i>
    <span><strong>Factures pro forma :</strong> les documents émis par ce module sont des documents commerciaux. Ils ne sont ni des factures normalisées (e-MECeF / DGI), ni des pièces comptables ou fiscales, et ne remplacent pas la facture normalisée exigée par la réglementation béninoise pour une vente réalisée. Cette décision est assumée par ADJIA Company et à confirmer avec votre comptable (voir docs/FACTURATION.md).</span></div>
