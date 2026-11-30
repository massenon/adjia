@extends('admin.master', ['menu' => 'ventes', 'submenu' => 'facturation'])
@section('title', $title)
@php
    use App\Support\Facturation\Money;
    $urlStatut = fn (?string $statut) => route('admin.facturation.documents.index', array_filter(['segment' => $segment] + request()->except('statut', 'page') + ['statut' => $statut]));
    $tri = fn (string $colonne) => route('admin.facturation.documents.index', ['segment' => $segment] + request()->except('page') + ['tri' => $colonne, 'sens' => (request('tri') === $colonne && request('sens') === 'asc') ? 'desc' : 'asc']);
    $sensAria = fn (string $colonne) => request('tri') === $colonne ? (request('sens') === 'asc' ? 'ascending' : 'descending') : 'none';
    $nouveau = ['devis' => 'Nouveau devis', 'factures' => 'Nouvelle facture pro forma', 'avoirs' => 'Nouvel avoir'][$segment];
@endphp
@section('content')
    @include('admin.pages.facturation._nav', ['titre' => $title, 'actif' => $segment])

    <div class="bg-style p-3 mb-30">
        <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
            <ul class="fact-tabs mb-0" aria-label="Filtrer par statut">
                <li><a href="{{ $urlStatut(null) }}" @if (empty($filtres['statut'])) aria-current="page" @endif>Tous <span class="fact-count">{{ $total }}</span></a></li>
                @foreach ($statuts as $cle => $libelle)
                    <li><a href="{{ $urlStatut($cle) }}" @if (($filtres['statut'] ?? null) === $cle) aria-current="page" @endif>{{ $libelle }} <span class="fact-count">{{ $compteurs[$cle] ?? 0 }}</span></a></li>
                @endforeach
                @if ($type === 'facture')
                    <li><a href="{{ $urlStatut('en_retard') }}" @if (($filtres['statut'] ?? null) === 'en_retard') aria-current="page" @endif>En retard <span class="fact-count">{{ $enRetard }}</span></a></li>
                @endif
            </ul>
            <div class="fact-actions">
                @can('facturation-export')
                    <a class="tf-btn btn-stroke btn-sm" href="{{ route('admin.facturation.documents.export', ['segment' => $segment] + request()->except('page')) }}"><i class="fas fa-file-csv" aria-hidden="true"></i> Exporter en CSV</a>
                @endcan
                @if ($type !== 'avoir')
                    @can('facturation-create')
                        <a class="tf-btn btn-primary btn-sm" href="{{ route('admin.facturation.documents.create', $segment) }}"><i class="fas fa-plus" aria-hidden="true"></i> {{ $nouveau }}</a>
                    @endcan
                @endif
            </div>
        </div>

        <form method="get" class="fact-filtres" role="search" aria-label="Rechercher dans les {{ $segment }}">
            @if (! empty($filtres['statut']))<input type="hidden" name="statut" value="{{ $filtres['statut'] }}">@endif
            <div class="tf-field grow">
                <label for="f-q">Recherche</label>
                <input id="f-q" type="search" name="q" value="{{ $filtres['q'] ?? '' }}" placeholder="Numéro, client, objet">
            </div>
            <div class="tf-field">
                <label for="f-du">Émis du</label>
                <input id="f-du" type="date" name="du" value="{{ $filtres['du'] ?? '' }}">
            </div>
            <div class="tf-field">
                <label for="f-au">au</label>
                <input id="f-au" type="date" name="au" value="{{ $filtres['au'] ?? '' }}">
            </div>
            <button type="submit" class="tf-btn btn-primary">Filtrer</button>
            @if (array_diff_key($filtres, ['tri' => 1, 'sens' => 1]))
                <a class="tf-btn btn-stroke" href="{{ route('admin.facturation.documents.index', $segment) }}">Réinitialiser</a>
            @endif
        </form>

        <p class="fact-resume" aria-live="polite">
            <span>{{ $documents->total() }} {{ $documents->total() > 1 ? 'résultats' : 'résultat' }}</span>
            <span>Total TTC émis : <strong>{{ Money::fcfa($totaux['ttc']) }}</strong></span>
            @if ($type === 'facture')<span>Reste à encaisser : <strong>{{ Money::fcfa($totaux['reste']) }}</strong></span>@endif
        </p>

        <div class="table-responsive">
            <table class="table table-hover align-middle fact-table">
                <caption class="adm-sr-only">Liste des {{ $segment }}</caption>
                <thead>
                    <tr>
                        <th scope="col" aria-sort="{{ $sensAria('numero') }}"><a href="{{ $tri('numero') }}">Numéro</a></th>
                        <th scope="col" aria-sort="{{ $sensAria('client_nom') }}"><a href="{{ $tri('client_nom') }}">Client</a></th>
                        <th scope="col" class="d-none d-md-table-cell" aria-sort="{{ $sensAria('date_emission') }}"><a href="{{ $tri('date_emission') }}">Émission</a></th>
                        <th scope="col" class="d-none d-lg-table-cell">{{ $type === 'devis' ? 'Validité' : ($type === 'facture' ? 'Échéance' : 'Facture pro forma') }}</th>
                        <th scope="col" class="fact-num" aria-sort="{{ $sensAria('total_ttc') }}"><a href="{{ $tri('total_ttc') }}">Total TTC</a></th>
                        @if ($type === 'facture')<th scope="col" class="fact-num d-none d-md-table-cell">Reste dû</th>@endif
                        <th scope="col">Statut</th>
                        <th scope="col"><span class="adm-sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($documents as $d)
                        <tr>
                            <td><a href="{{ route('admin.facturation.documents.show', $d) }}"><strong>{{ $d->reference() }}</strong></a></td>
                            <td>{{ $d->client_nom }}@if ($d->client_entreprise)<div class="small text-muted">{{ $d->client_entreprise }}</div>@endif</td>
                            <td class="d-none d-md-table-cell">{{ $d->date_emission?->format('d/m/Y') ?? '—' }}</td>
                            <td class="d-none d-lg-table-cell">
                                @if ($type === 'devis'){{ $d->validite_jusqu_au?->format('d/m/Y') ?? '—' }}
                                @elseif ($type === 'facture')<span @class(['fact-retard' => $d->estEnRetard()])>{{ $d->date_echeance?->format('d/m/Y') ?? '—' }}</span>
                                @else{{ $d->parent?->numero ?? '—' }}@endif
                            </td>
                            <td class="fact-num">{{ Money::fcfa($d->total_ttc) }}</td>
                            @if ($type === 'facture')<td class="fact-num d-none d-md-table-cell">{{ $d->estBrouillon() ? '—' : Money::fcfa($d->solde()) }}</td>@endif
                            <td><span class="adm-badge {{ $d->classeBadge() }}">{{ $d->libelleStatut() }}</span>@if ($d->estEnRetard())<span class="adm-badge adm-badge--danger">En retard</span>@endif</td>
                            <td class="text-end"><a class="tf-btn btn-stroke btn-sm" href="{{ route('admin.facturation.documents.show', $d) }}">Ouvrir<span class="adm-sr-only"> {{ $d->reference() }}</span></a></td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="fact-vide">Aucun document ne correspond à ces critères.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $documents->links('pagination::bootstrap-4') }}
    </div>
@endsection
