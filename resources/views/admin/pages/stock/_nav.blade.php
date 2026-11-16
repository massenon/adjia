{{-- En-tête commun des modules Stock et Achats. Variables : $titre, $actif (dashboard|articles|mouvements|inventaires|nomenclatures|ordres|fournisseurs|bons|reappro|reglages) --}}
<link rel="stylesheet" href="{{ asset('backend/css/facturation.css') }}">
<link rel="stylesheet" href="{{ asset('backend/css/stock.css') }}">
@php
    $onglets = [
        ['dashboard', 'Tableau de bord', 'admin.stock.dashboard', 'stock-dashboard'],
        ['articles', 'Articles', 'admin.stock.articles.index', 'stock-list'],
        ['mouvements', 'Mouvements', 'admin.stock.mouvements.index', 'stock-list'],
        ['inventaires', 'Inventaires', 'admin.stock.inventaires.index', 'stock-inventory'],
        ['nomenclatures', 'Nomenclatures', 'admin.stock.nomenclatures.index', 'stock-bom'],
        ['ordres', 'Fabrication', 'admin.stock.ordres.index', 'stock-manufacturing'],
        ['fournisseurs', 'Fournisseurs', 'admin.stock.fournisseurs.index', 'achats-list'],
        ['bons', 'Bons de commande', 'admin.stock.bons.index', 'achats-list'],
        ['reappro', 'À réapprovisionner', 'admin.stock.reappro.index', 'achats-reorder'],
        ['reglages', 'Réglages', 'admin.stock.reglages.edit', 'stock-settings'],
    ];
@endphp
<div class="breadcrumb__content">
    <div class="breadcrumb__content__left">
        <div class="breadcrumb__title"><h2>{{ $titre }}</h2></div>
    </div>
    <div class="breadcrumb__content__right">
        <nav aria-label="Fil d’Ariane">
            <ul class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Accueil</a></li>
                <li class="breadcrumb-item">Achats &amp; stock</li>
                <li class="breadcrumb-item active" aria-current="page">{{ $titre }}</li>
            </ul>
        </nav>
    </div>
</div>
<nav aria-label="Navigation Achats et stock">
    <ul class="fact-nav">
        @foreach ($onglets as [$cle, $libelle, $route, $permission])
            @can($permission)
                <li><a href="{{ route($route) }}" @if ($actif === $cle) aria-current="page" @endif>{{ $libelle }}</a></li>
            @endcan
        @endforeach
    </ul>
</nav>
