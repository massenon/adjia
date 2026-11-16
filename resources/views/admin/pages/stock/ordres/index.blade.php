@extends('admin.master')
@section('title', $title)
@php use App\Models\Stock\OrdreFabrication; use App\Support\Stock\Qty; @endphp
@section('content')
    @include('admin.pages.stock._nav', ['titre' => $title, 'actif' => 'ordres'])

    <div class="bg-style p-3 mb-30">
        <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
            <p class="stk-sous-titre mb-0">À la validation d’un ordre, les matières de la nomenclature sortent automatiquement du stock.</p>
            <a class="tf-btn btn-primary btn-sm" href="{{ route('admin.stock.ordres.create') }}"><i class="fas fa-plus" aria-hidden="true"></i> Nouvel ordre de fabrication</a>
        </div>
        <div class="table-responsive">
            <table class="table fact-table align-middle">
                <caption class="adm-sr-only">Liste des ordres de fabrication</caption>
                <thead><tr><th scope="col">Ordre</th><th scope="col">Produit</th><th scope="col" class="fact-num">Quantité</th><th scope="col" class="d-none d-md-table-cell">Emplacement</th><th scope="col" class="d-none d-lg-table-cell">Prévu le</th><th scope="col">Statut</th><th scope="col"><span class="adm-sr-only">Actions</span></th></tr></thead>
                <tbody>
                    @forelse ($ordres as $o)
                        <tr>
                            <td><a href="{{ route('admin.stock.ordres.show', $o) }}"><strong>{{ $o->reference() }}</strong></a></td>
                            <td>{{ $o->article->nom }}</td>
                            <td class="fact-num">{{ Qty::format($o->quantite) }} {{ $o->article->uniteStock->symbole }}</td>
                            <td class="d-none d-md-table-cell">{{ $o->emplacement->nom }}</td>
                            <td class="d-none d-lg-table-cell">{{ $o->date_prevue?->format('d/m/Y') ?? '—' }}</td>
                            <td><span class="adm-badge {{ ['brouillon' => 'adm-badge--muted', 'valide' => 'adm-badge--success', 'annule' => 'adm-badge--danger'][$o->statut] }}">{{ OrdreFabrication::STATUTS[$o->statut] }}</span></td>
                            <td class="text-end"><a class="tf-btn btn-stroke btn-sm" href="{{ route('admin.stock.ordres.show', $o) }}">Ouvrir<span class="adm-sr-only"> {{ $o->reference() }}</span></a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="fact-vide">Aucun ordre de fabrication. Créez d’abord une nomenclature.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $ordres->links('pagination::bootstrap-4') }}
    </div>
@endsection
