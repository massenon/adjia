@extends('admin.master')
@section('title', $title)
@php use App\Support\Facturation\Money; use App\Models\Caisse\Vente; @endphp
@section('content')
    @include('admin.pages.caisse._nav', ['titre' => $title, 'actif' => 'ventes'])

    <div class="bg-style p-3 mb-30">
        <form method="get" class="fact-filtres" role="search" aria-label="Filtrer les ventes">
            <div class="tf-field grow"><label for="f-q">Recherche</label><input id="f-q" type="search" name="q" value="{{ $filtres['q'] ?? '' }}" placeholder="Ticket, facture pro forma, client, téléphone"></div>
            <div class="tf-field"><label for="f-du">Du</label><input id="f-du" type="date" name="du" value="{{ $filtres['du'] ?? '' }}"></div>
            <div class="tf-field"><label for="f-au">Au</label><input id="f-au" type="date" name="au" value="{{ $filtres['au'] ?? '' }}"></div>
            <div class="tf-field"><label for="f-pv">Point de vente</label><select id="f-pv" name="point_vente_id"><option value="">Tous</option>@foreach ($pointsVente as $pv)<option value="{{ $pv->id }}" @selected((int) ($filtres['point_vente_id'] ?? 0) === $pv->id)>{{ $pv->nom }}</option>@endforeach</select></div>
            <div class="tf-field"><label for="f-mode">Mode de paiement</label><select id="f-mode" name="mode"><option value="">Tous</option>@foreach ($modes as $code => $m)<option value="{{ $code }}" @selected(($filtres['mode'] ?? '') === $code)>{{ $m['label'] }}</option>@endforeach</select></div>
            <div class="tf-field"><label for="f-etat">Statut</label><select id="f-etat" name="etat"><option value="">Tous</option>@foreach (Vente::ETATS as $cle => $l)<option value="{{ $cle }}" @selected(($filtres['etat'] ?? '') === $cle)>{{ $l }}</option>@endforeach</select></div>
            <button type="submit" class="tf-btn btn-primary">Filtrer</button>
            @if (array_filter($filtres))<a class="tf-btn btn-stroke" href="{{ route('admin.caisse.ventes.index') }}">Réinitialiser</a>@endif
            @can('caisse-rapports')<a class="tf-btn btn-stroke" href="{{ route('admin.caisse.ventes.export', request()->except('page')) }}"><i class="fas fa-file-csv" aria-hidden="true"></i> Exporter en CSV</a>@endcan
        </form>

        <p class="fact-resume" aria-live="polite"><span>{{ $totaux['n'] }} {{ $totaux['n'] > 1 ? 'ventes' : 'vente' }}</span><span>Total TTC : <strong>{{ Money::fcfa($totaux['ttc']) }}</strong></span></p>

        <div class="table-responsive">
            <table class="table table-hover align-middle fact-table">
                <caption class="adm-sr-only">Historique des ventes de caisse</caption>
                <thead><tr>
                    <th scope="col">Ticket</th><th scope="col">Date</th><th scope="col" class="d-none d-md-table-cell">Point de vente</th><th scope="col" class="d-none d-lg-table-cell">Client</th>
                    <th scope="col" class="d-none d-lg-table-cell">Paiement</th><th scope="col" class="fact-num">Total TTC</th><th scope="col">Statut</th><th scope="col"><span class="adm-sr-only">Actions</span></th>
                </tr></thead>
                <tbody>
                @forelse ($ventes as $v)
                    @php $etat = $v->etat(); @endphp
                    <tr>
                        <td><a href="{{ route('admin.caisse.ventes.show', $v) }}"><strong>{{ $v->reference() }}</strong></a>@if ($v->hors_ligne)<span class="adm-badge adm-badge--info">Hors ligne</span>@endif @if ($v->avertissements)<span class="adm-badge adm-badge--warning">Avertissement</span>@endif<div class="small text-muted">{{ $v->document?->numero }}</div></td>
                        <td>{{ $v->vendu_le->format('d/m/Y H:i') }}</td>
                        <td class="d-none d-md-table-cell">{{ $v->pointVente?->nom }}<div class="small text-muted">{{ $v->caissier?->name }}</div></td>
                        <td class="d-none d-lg-table-cell">{{ $v->client_nom ?? 'Comptoir' }}</td>
                        <td class="d-none d-lg-table-cell">{{ $v->paiements->map(fn ($p) => $p->libelleMode())->implode(' + ') }}</td>
                        <td class="fact-num">{{ Money::fcfa($v->total_ttc) }}</td>
                        <td><span class="adm-badge {{ ['valide' => 'adm-badge--success', 'retour_partiel' => 'adm-badge--warning', 'annulee' => 'adm-badge--danger'][$etat] }}">{{ Vente::ETATS[$etat] }}</span></td>
                        <td class="text-end"><a class="tf-btn btn-stroke btn-sm" href="{{ route('admin.caisse.ventes.show', $v) }}">Ouvrir<span class="adm-sr-only"> {{ $v->reference() }}</span></a></td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="fact-vide">Aucune vente ne correspond à ces critères.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $ventes->links('pagination::bootstrap-4') }}
    </div>
@endsection
