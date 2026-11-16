@extends('admin.master')
@section('title', $title)
@php
    use App\Models\Stock\BonCommande;
    use App\Support\Facturation\Money;
    $url = fn (?string $statut) => route('admin.stock.bons.index', array_filter(request()->except('statut', 'page') + ['statut' => $statut]));
@endphp
@section('content')
    @include('admin.pages.stock._nav', ['titre' => $title, 'actif' => 'bons'])

    <div class="bg-style p-3 mb-30">
        <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
            <ul class="fact-tabs mb-0" aria-label="Filtrer par statut">
                <li><a href="{{ $url(null) }}" @if ($statut === '') aria-current="page" @endif>Tous <span class="fact-count">{{ $total }}</span></a></li>
                @foreach (BonCommande::STATUTS as $cle => $libelle)
                    <li><a href="{{ $url($cle) }}" @if ($statut === $cle) aria-current="page" @endif>{{ $libelle }} <span class="fact-count">{{ $compteurs[$cle] ?? 0 }}</span></a></li>
                @endforeach
                <li><a href="{{ $url('en_retard') }}" @if ($statut === 'en_retard') aria-current="page" @endif>En retard <span class="fact-count">{{ $enRetard }}</span></a></li>
            </ul>
            @can('achats-create')<a class="tf-btn btn-primary btn-sm" href="{{ route('admin.stock.bons.create') }}"><i class="fas fa-plus" aria-hidden="true"></i> Nouveau bon de commande</a>@endcan
        </div>

        <form method="get" class="fact-filtres" role="search" aria-label="Rechercher un bon de commande">
            @if ($statut !== '')<input type="hidden" name="statut" value="{{ $statut }}">@endif
            <div class="tf-field grow"><label for="f-q">Recherche</label><input id="f-q" type="search" name="q" value="{{ $q }}" placeholder="Numéro ou fournisseur"></div>
            <button type="submit" class="tf-btn btn-primary">Rechercher</button>
        </form>

        <div class="table-responsive">
            <table class="table table-hover fact-table align-middle">
                <caption class="adm-sr-only">Liste des bons de commande</caption>
                <thead><tr><th scope="col">Numéro</th><th scope="col">Fournisseur</th><th scope="col" class="d-none d-md-table-cell">Émission</th><th scope="col" class="d-none d-lg-table-cell">Livraison prévue</th><th scope="col" class="fact-num">Total</th><th scope="col">Statut</th><th scope="col"><span class="adm-sr-only">Actions</span></th></tr></thead>
                <tbody>
                    @forelse ($bons as $b)
                        <tr>
                            <td><a href="{{ route('admin.stock.bons.show', $b) }}"><strong>{{ $b->reference() }}</strong></a></td>
                            <td>{{ $b->fournisseur->raison_sociale }}</td>
                            <td class="d-none d-md-table-cell">{{ $b->date_emission?->format('d/m/Y') ?? '—' }}</td>
                            <td class="d-none d-lg-table-cell"><span @class(['fact-retard' => $b->estEnRetard()])>{{ $b->date_livraison_prevue?->format('d/m/Y') ?? '—' }}</span></td>
                            <td class="fact-num">{{ Money::fcfa($b->total) }}</td>
                            <td><span class="adm-badge {{ $b->classeBadge() }}">{{ $b->libelleStatut() }}</span>@if ($b->estEnRetard()) <span class="adm-badge adm-badge--danger">En retard</span>@endif</td>
                            <td class="text-end"><a class="tf-btn btn-stroke btn-sm" href="{{ route('admin.stock.bons.show', $b) }}">Ouvrir<span class="adm-sr-only"> {{ $b->reference() }}</span></a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="fact-vide">Aucun bon de commande ne correspond à ces critères.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $bons->links('pagination::bootstrap-4') }}
    </div>
@endsection
