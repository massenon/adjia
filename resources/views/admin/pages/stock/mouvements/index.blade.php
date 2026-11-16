@extends('admin.master')
@section('title', $title)
@php
    use App\Models\Stock\Mouvement;
    use App\Support\Facturation\Money;
    use App\Support\Stock\Qty;
@endphp
@section('content')
    @include('admin.pages.stock._nav', ['titre' => $title, 'actif' => 'mouvements'])

    <div class="bg-style p-3 mb-30">
        <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
            <p class="stk-sous-titre mb-0">Journal en lecture seule : un mouvement n’est jamais modifié ni supprimé, une erreur se corrige par un mouvement inverse.</p>
            @can('stock-movement')<button type="button" class="tf-btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modal-mouvement" data-stk-mouvement><i class="fas fa-plus" aria-hidden="true"></i> Enregistrer un mouvement</button>@endcan
        </div>

        <form method="get" class="fact-filtres" role="search" aria-label="Filtrer le journal des mouvements">
            @if ($articleFiltre)<input type="hidden" name="article_id" value="{{ $articleFiltre->id }}">@endif
            <div class="tf-field"><label for="f-type">Type</label>
                <select id="f-type" name="type"><option value="">Tous</option>@foreach (Mouvement::TYPES as $cle => [$libelle])<option value="{{ $cle }}" @selected(($filtres['type'] ?? '') === $cle)>{{ $libelle }}</option>@endforeach</select></div>
            <div class="tf-field"><label for="f-emp">Emplacement</label>
                <select id="f-emp" name="emplacement_id"><option value="">Tous</option>@foreach ($emplacements as $e)<option value="{{ $e->id }}" @selected(($filtres['emplacement_id'] ?? '') == $e->id)>{{ $e->nom }}</option>@endforeach</select></div>
            <div class="tf-field"><label for="f-du">Du</label><input id="f-du" type="date" name="du" value="{{ $filtres['du'] ?? '' }}"></div>
            <div class="tf-field"><label for="f-au">au</label><input id="f-au" type="date" name="au" value="{{ $filtres['au'] ?? '' }}"></div>
            <button type="submit" class="tf-btn btn-primary">Filtrer</button>
            @if ($filtres)<a class="tf-btn btn-stroke" href="{{ route('admin.stock.mouvements.index') }}">Réinitialiser</a>@endif
        </form>
        @if ($articleFiltre)<p class="fact-resume"><span>Article : <strong>{{ $articleFiltre->nom }}</strong></span></p>@endif

        <div class="table-responsive">
            <table class="table fact-table align-middle">
                <caption class="adm-sr-only">Journal des mouvements de stock</caption>
                <thead><tr><th scope="col">Date</th><th scope="col">Article</th><th scope="col">Type</th><th scope="col">Emplacement</th><th scope="col" class="fact-num">Quantité</th><th scope="col" class="fact-num d-none d-lg-table-cell">Coût unitaire</th><th scope="col" class="d-none d-lg-table-cell">Référence et motif</th><th scope="col" class="d-none d-xl-table-cell">Par</th></tr></thead>
                <tbody>
                    @forelse ($mouvements as $m)
                        <tr>
                            <td>{{ $m->date_mouvement->format('d/m/Y H:i') }}</td>
                            <td><a href="{{ route('admin.stock.articles.show', $m->article_id) }}">{{ $m->article->nom }}</a><div class="small text-muted">{{ $m->article->reference }}</div></td>
                            <td>{{ $m->libelleType() }}</td>
                            <td>{{ $m->emplacement->nom }}</td>
                            <td class="fact-num {{ Qty::estNegatif((string) $m->quantite) ? 'stk-neg' : 'stk-pos' }}">{{ Qty::estPositif((string) $m->quantite) ? '+' : '' }}{{ Qty::format($m->quantite) }} {{ $m->article->uniteStock->symbole }}</td>
                            <td class="fact-num d-none d-lg-table-cell">{{ $m->cout_unitaire !== null ? Money::fcfa($m->cout_unitaire) : '—' }}</td>
                            <td class="d-none d-lg-table-cell">{{ $m->reference_document }}@if ($m->reference_document && $m->motif) · @endif{{ $m->motif }}</td>
                            <td class="d-none d-xl-table-cell">{{ $m->utilisateur?->name ?? 'Système' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="fact-vide">Aucun mouvement ne correspond à ces critères.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $mouvements->links('pagination::bootstrap-4') }}
    </div>

    @can('stock-movement')@include('admin.pages.stock._mouvement_modal')@endcan
@endsection

@push('post_scripts')
    <script src="{{ asset('backend/js/facturation/facturation.js') }}"></script>
    <script src="{{ asset('backend/js/stock/stock.js') }}"></script>
@endpush
