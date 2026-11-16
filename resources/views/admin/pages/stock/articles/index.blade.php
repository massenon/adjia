@extends('admin.master')
@section('title', $title)
@php
    use App\Models\Stock\Article as A;
    use App\Support\Facturation\Money;
    use App\Support\Stock\Qty;
    $urlEtat = fn (?string $etat) => route('admin.stock.articles.index', array_filter(request()->except('etat', 'page') + ['etat' => $etat]));
    $tri = fn (string $colonne) => route('admin.stock.articles.index', request()->except('page') + ['tri' => $colonne, 'sens' => (request('tri') === $colonne && request('sens') === 'asc') ? 'desc' : 'asc']);
    $sensAria = fn (string $colonne) => request('tri') === $colonne ? (request('sens') === 'asc' ? 'ascending' : 'descending') : 'none';
@endphp
@section('content')
    @include('admin.pages.stock._nav', ['titre' => $title, 'actif' => 'articles'])

    <div class="bg-style p-3 mb-30">
        <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
            <ul class="fact-tabs mb-0" aria-label="Filtrer par état du stock">
                <li><a href="{{ $urlEtat(null) }}" @if (empty($filtres['etat'])) aria-current="page" @endif>Tous</a></li>
                @foreach (A::ETATS as $cle => $libelle)
                    <li><a href="{{ $urlEtat($cle) }}" @if (($filtres['etat'] ?? null) === $cle) aria-current="page" @endif>{{ $libelle }} <span class="fact-count">{{ $compteurs[$cle] }}</span></a></li>
                @endforeach
            </ul>
            <div class="fact-actions">
                @can('stock-movement')<button type="button" class="tf-btn btn-stroke btn-sm" data-bs-toggle="modal" data-bs-target="#modal-mouvement" data-stk-mouvement><i class="fas fa-right-left" aria-hidden="true"></i> Mouvement</button>@endcan
                @can('stock-import')<a class="tf-btn btn-stroke btn-sm" href="{{ route('admin.stock.articles.import') }}"><i class="fas fa-file-import" aria-hidden="true"></i> Importer</a>@endcan
                @can('stock-export')<a class="tf-btn btn-stroke btn-sm" href="{{ route('admin.stock.articles.export', request()->except('page')) }}"><i class="fas fa-file-csv" aria-hidden="true"></i> Exporter en CSV</a>@endcan
                @can('stock-create')<a class="tf-btn btn-primary btn-sm" href="{{ route('admin.stock.articles.create') }}"><i class="fas fa-plus" aria-hidden="true"></i> Nouvel article</a>@endcan
            </div>
        </div>

        <form method="get" class="fact-filtres" role="search" aria-label="Rechercher dans les articles">
            @if (! empty($filtres['etat']))<input type="hidden" name="etat" value="{{ $filtres['etat'] }}">@endif
            <div class="tf-field grow"><label for="f-q">Recherche</label><input id="f-q" type="search" name="q" value="{{ $filtres['q'] ?? '' }}" placeholder="Nom ou référence"></div>
            <div class="tf-field"><label for="f-type">Type</label>
                <select id="f-type" name="type"><option value="">Tous</option>@foreach (A::TYPES as $cle => $libelle)<option value="{{ $cle }}" @selected(($filtres['type'] ?? '') === $cle)>{{ $libelle }}</option>@endforeach</select></div>
            <div class="tf-field"><label for="f-cat">Catégorie</label>
                <select id="f-cat" name="categorie_id"><option value="">Toutes</option>@foreach ($categories as $c)<option value="{{ $c->id }}" @selected(($filtres['categorie_id'] ?? '') == $c->id)>{{ $c->nom }}</option>@endforeach</select></div>
            <div class="tf-field"><label for="f-emp">Emplacement</label>
                <select id="f-emp" name="emplacement_id"><option value="">Tous</option>@foreach ($emplacements as $e)<option value="{{ $e->id }}" @selected(($filtres['emplacement_id'] ?? '') == $e->id)>{{ $e->nom }}</option>@endforeach</select></div>
            <div class="tf-field"><label for="f-actif">Statut</label>
                <select id="f-actif" name="actif"><option value="">Tous</option><option value="1" @selected(($filtres['actif'] ?? '') === '1')>Actifs</option><option value="0" @selected(($filtres['actif'] ?? '') === '0')>Inactifs</option></select></div>
            <button type="submit" class="tf-btn btn-primary">Filtrer</button>
            @if (array_diff_key($filtres, ['tri' => 1, 'sens' => 1]))<a class="tf-btn btn-stroke" href="{{ route('admin.stock.articles.index') }}">Réinitialiser</a>@endif
        </form>

        <p class="fact-resume" aria-live="polite"><span>{{ $articles->total() }} {{ $articles->total() > 1 ? 'articles' : 'article' }}</span></p>

        <div class="table-responsive">
            <table class="table table-hover align-middle fact-table">
                <caption class="adm-sr-only">Liste des articles de stock</caption>
                <thead>
                    <tr>
                        <th scope="col" aria-sort="{{ $sensAria('reference') }}"><a href="{{ $tri('reference') }}">Référence</a></th>
                        <th scope="col" aria-sort="{{ $sensAria('nom') }}"><a href="{{ $tri('nom') }}">Article</a></th>
                        <th scope="col" class="d-none d-lg-table-cell">Type</th>
                        <th scope="col" class="fact-num" aria-sort="{{ $sensAria('stock_total') }}"><a href="{{ $tri('stock_total') }}">Stock</a></th>
                        <th scope="col" class="fact-num d-none d-md-table-cell">Seuil</th>
                        <th scope="col" class="fact-num d-none d-lg-table-cell" aria-sort="{{ $sensAria('cmp') }}"><a href="{{ $tri('cmp') }}">Coût moyen</a></th>
                        <th scope="col">État</th>
                        <th scope="col"><span class="adm-sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($articles as $a)
                        @php $total = Qty::norm((string) $a->stock_total); $etat = $a->etatPour($total); @endphp
                        <tr>
                            <td><a href="{{ route('admin.stock.articles.show', $a) }}"><strong>{{ $a->reference }}</strong></a></td>
                            <td>{{ $a->nom }}@if (! $a->actif) <span class="adm-badge adm-badge--muted">Inactif</span>@endif<div class="small text-muted">{{ $a->categorie?->nom ?? 'Sans catégorie' }}</div></td>
                            <td class="d-none d-lg-table-cell">{{ $a->libelleType() }}</td>
                            <td class="fact-num">{{ Qty::format($total) }} {{ $a->uniteStock->symbole }}</td>
                            <td class="fact-num d-none d-md-table-cell">{{ Qty::format($a->seuil_minimum) }}</td>
                            <td class="fact-num d-none d-lg-table-cell">{{ Money::fcfa($a->cmp) }}</td>
                            <td><span class="adm-badge {{ A::classeEtat($etat) }}">{{ A::ETATS[$etat] }}</span></td>
                            <td class="text-end"><a class="tf-btn btn-stroke btn-sm" href="{{ route('admin.stock.articles.show', $a) }}">Ouvrir<span class="adm-sr-only"> {{ $a->nom }}</span></a></td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="fact-vide">Aucun article ne correspond à ces critères. @can('stock-create')<a href="{{ route('admin.stock.articles.create') }}">Créer le premier article</a>@endcan</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $articles->links('pagination::bootstrap-4') }}
    </div>

    @can('stock-movement')@include('admin.pages.stock._mouvement_modal')@endcan
@endsection

@push('post_scripts')
    <script src="{{ asset('backend/js/facturation/facturation.js') }}"></script>
    <script src="{{ asset('backend/js/stock/stock.js') }}"></script>
@endpush
