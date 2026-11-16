{{-- En-tête commun des écrans d'administration de la Caisse. Variables : $titre, $actif (dashboard|ventes|sessions|mouvements|parametres) --}}
<link rel="stylesheet" href="{{ asset('backend/css/facturation.css') }}">
@php
    $onglets = [
        ['dashboard', 'Tableau de bord', 'admin.caisse.dashboard', 'caisse-rapports'],
        ['ventes', 'Ventes', 'admin.caisse.ventes.index', 'caisse-voir'],
        ['sessions', 'Sessions et rapports Z', 'admin.caisse.sessions.index', 'caisse-rapports'],
        ['mouvements', 'Mouvements de caisse', 'admin.caisse.mouvements.index', 'caisse-voir'],
        ['parametres', 'Paramètres', 'admin.caisse.parametres.edit', 'caisse-parametres'],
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
                <li class="breadcrumb-item">Caisse</li>
                <li class="breadcrumb-item active" aria-current="page">{{ $titre }}</li>
            </ul>
        </nav>
    </div>
</div>
<nav aria-label="Navigation Caisse">
    <ul class="fact-nav">
        @can('caisse-vendre')
            <li><a href="{{ route('admin.caisse.pos') }}" target="_blank" rel="noopener"><i class="fas fa-cash-register" aria-hidden="true"></i>&nbsp;Écran de caisse<span class="adm-sr-only"> (s’ouvre dans un nouvel onglet)</span></a></li>
        @endcan
        @foreach ($onglets as [$cle, $libelle, $route, $permission])
            @can($permission)
                <li><a href="{{ route($route) }}" @if ($actif === $cle) aria-current="page" @endif>{{ $libelle }}</a></li>
            @endcan
        @endforeach
    </ul>
</nav>
