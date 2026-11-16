{{-- En-tête commun du module CRM : fil d'Ariane, navigation et configuration JS. $actif = dashboard|clients|opportunites|relances --}}
<link rel="stylesheet" href="{{ asset('backend/css/crm/crm.css') }}">
<div class="row">
    <div class="col-md-12">
        <div class="breadcrumb__content">
            <div class="breadcrumb__content__left">
                <div class="breadcrumb__title"><h2>{{ $titre }}</h2></div>
            </div>
            <div class="breadcrumb__content__right">
                <nav aria-label="breadcrumb">
                    <ul class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Accueil</a></li>
                        <li class="breadcrumb-item">CRM</li>
                        <li class="breadcrumb-item active" aria-current="page">{{ $titre }}</li>
                    </ul>
                </nav>
            </div>
        </div>
    </div>
</div>
<nav class="crm-nav" aria-label="Navigation CRM">
    @can('crm-dashboard')
        <a href="{{ route('admin.crm.dashboard') }}" @class(['active' => $actif === 'dashboard'])>Tableau de bord</a>
    @endcan
    @can('crm-client-list')
        <a href="{{ route('admin.crm.clients.index') }}" @class(['active' => $actif === 'clients'])>Clients</a>
    @endcan
    @can('crm-opportunite-list')
        <a href="{{ route('admin.crm.opportunites.index') }}" @class(['active' => $actif === 'opportunites'])>Opportunités</a>
    @endcan
    @can('crm-relance-list')
        <a href="{{ route('admin.crm.relances.index') }}" @class(['active' => $actif === 'relances'])>Relances</a>
    @endcan
</nav>
<script>window.CRM = { csrf: @json(csrf_token()) };</script>
