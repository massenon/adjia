@extends('admin.master')
@section('title', $title)
@php use App\Support\Facturation\Money; @endphp
@section('content')
    @include('admin.pages.caisse._nav', ['titre' => $title, 'actif' => 'sessions'])

    <div class="bg-style p-3 mb-30">
        <form method="get" class="fact-filtres" role="search" aria-label="Filtrer les sessions">
            <div class="tf-field"><label for="f-du">Du</label><input id="f-du" type="date" name="du" value="{{ $filtres['du'] ?? '' }}"></div>
            <div class="tf-field"><label for="f-au">Au</label><input id="f-au" type="date" name="au" value="{{ $filtres['au'] ?? '' }}"></div>
            <div class="tf-field"><label for="f-pv">Point de vente</label><select id="f-pv" name="point_vente_id"><option value="">Tous</option>@foreach ($pointsVente as $pv)<option value="{{ $pv->id }}" @selected((int) ($filtres['point_vente_id'] ?? 0) === $pv->id)>{{ $pv->nom }}</option>@endforeach</select></div>
            <div class="tf-field"><label for="f-statut">Statut</label><select id="f-statut" name="statut"><option value="">Tous</option><option value="ouverte" @selected(($filtres['statut'] ?? '') === 'ouverte')>Ouverte</option><option value="cloturee" @selected(($filtres['statut'] ?? '') === 'cloturee')>Clôturée</option></select></div>
            <button type="submit" class="tf-btn btn-primary">Filtrer</button>
            @if (array_filter($filtres))<a class="tf-btn btn-stroke" href="{{ route('admin.caisse.sessions.index') }}">Réinitialiser</a>@endif
            <a class="tf-btn btn-stroke" href="{{ route('admin.caisse.sessions.export', request()->except('page')) }}"><i class="fas fa-file-csv" aria-hidden="true"></i> Exporter en CSV</a>
        </form>

        <div class="table-responsive">
            <table class="table table-hover align-middle fact-table">
                <caption class="adm-sr-only">Sessions de caisse</caption>
                <thead><tr><th scope="col">Rapport Z</th><th scope="col">Point de vente</th><th scope="col" class="d-none d-md-table-cell">Caissier</th><th scope="col">Ouverture</th><th scope="col" class="d-none d-lg-table-cell">Clôture</th><th scope="col" class="fact-num">Ventes</th><th scope="col" class="fact-num d-none d-md-table-cell">Total TTC</th><th scope="col" class="fact-num">Écart</th><th scope="col"><span class="adm-sr-only">Actions</span></th></tr></thead>
                <tbody>
                @forelse ($sessions as $s)
                    <tr>
                        <td><a href="{{ route('admin.caisse.sessions.show', $s) }}"><strong>{{ $s->numero_z ?? 'En cours' }}</strong></a>@if ($s->estOuverte())<span class="adm-badge adm-badge--info">Ouverte</span>@endif</td>
                        <td>{{ $s->pointVente?->nom }}</td>
                        <td class="d-none d-md-table-cell">{{ $s->caissier?->name }}</td>
                        <td>{{ $s->ouverte_le->format('d/m/Y H:i') }}</td>
                        <td class="d-none d-lg-table-cell">{{ $s->cloturee_le?->format('d/m/Y H:i') ?? '—' }}</td>
                        <td class="fact-num">{{ $s->ventes_count }}</td>
                        <td class="fact-num d-none d-md-table-cell">{{ Money::fcfa((int) $s->ventes_sum_total_ttc) }}</td>
                        <td class="fact-num @if ($s->ecart < 0) fact-retard @endif">{{ $s->ecart === null ? '—' : Money::fcfa($s->ecart) }}</td>
                        <td class="text-end"><a class="tf-btn btn-stroke btn-sm" href="{{ route('admin.caisse.sessions.show', $s) }}">Ouvrir<span class="adm-sr-only"> {{ $s->numero_z ?? 'la session en cours' }}</span></a></td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="fact-vide">Aucune session ne correspond à ces critères.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $sessions->links('pagination::bootstrap-4') }}
    </div>
@endsection
