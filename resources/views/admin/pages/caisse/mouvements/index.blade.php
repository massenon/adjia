@extends('admin.master')
@section('title', $title)
@php use App\Support\Facturation\Money; use App\Models\Caisse\Mouvement; @endphp
@section('content')
    @include('admin.pages.caisse._nav', ['titre' => $title, 'actif' => 'mouvements'])

    <div class="bg-style p-3 mb-30">
        <form method="get" class="fact-filtres" role="search" aria-label="Filtrer les mouvements">
            <div class="tf-field"><label for="f-du">Du</label><input id="f-du" type="date" name="du" value="{{ $filtres['du'] ?? '' }}"></div>
            <div class="tf-field"><label for="f-au">Au</label><input id="f-au" type="date" name="au" value="{{ $filtres['au'] ?? '' }}"></div>
            <div class="tf-field"><label for="f-pv">Point de vente</label><select id="f-pv" name="point_vente_id"><option value="">Tous</option>@foreach ($pointsVente as $pv)<option value="{{ $pv->id }}" @selected((int) ($filtres['point_vente_id'] ?? 0) === $pv->id)>{{ $pv->nom }}</option>@endforeach</select></div>
            <div class="tf-field"><label for="f-type">Type</label><select id="f-type" name="type"><option value="">Tous</option>@foreach (Mouvement::TYPES as $cle => [$libelle])<option value="{{ $cle }}" @selected(($filtres['type'] ?? '') === $cle)>{{ $libelle }}</option>@endforeach</select></div>
            <button type="submit" class="tf-btn btn-primary">Filtrer</button>
            @if (array_filter($filtres))<a class="tf-btn btn-stroke" href="{{ route('admin.caisse.mouvements.index') }}">Réinitialiser</a>@endif
        </form>
        <p class="text-muted">Les dépôts, retraits et dépenses se saisissent depuis l’écran de caisse (Menu &gt; Mouvement de caisse). Les remboursements de retours y apparaissent automatiquement.</p>

        <div class="table-responsive">
            <table class="table table-hover align-middle fact-table">
                <caption class="adm-sr-only">Mouvements de caisse hors vente</caption>
                <thead><tr><th scope="col">Date</th><th scope="col">Type</th><th scope="col">Motif</th><th scope="col" class="d-none d-md-table-cell">Justificatif</th><th scope="col" class="d-none d-md-table-cell">Session</th><th scope="col" class="d-none d-lg-table-cell">Par</th><th scope="col" class="fact-num">Montant</th></tr></thead>
                <tbody>
                @forelse ($mouvements as $m)
                    <tr>
                        <td>{{ $m->created_at->format('d/m/Y H:i') }}</td>
                        <td>{{ $m->libelleType() }}</td>
                        <td>{{ $m->motif }}</td>
                        <td class="d-none d-md-table-cell">{{ $m->justificatif }}</td>
                        <td class="d-none d-md-table-cell">@can('caisse-rapports')<a href="{{ route('admin.caisse.sessions.show', $m->session_id) }}">{{ $m->session?->numero_z ?? 'En cours' }}</a>@else{{ $m->session?->numero_z ?? 'En cours' }}@endcan<div class="small text-muted">{{ $m->session?->pointVente?->nom }}</div></td>
                        <td class="d-none d-lg-table-cell">{{ $m->auteur?->name }}</td>
                        <td class="fact-num">{{ Mouvement::TYPES[$m->type][1] > 0 ? '+' : '-' }}{{ Money::fcfa($m->montant) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="fact-vide">Aucun mouvement ne correspond à ces critères.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $mouvements->links('pagination::bootstrap-4') }}
    </div>
@endsection
