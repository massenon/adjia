@extends('admin.master')
@section('title', $title)
@php
    use App\Models\Stock\OrdreFabrication;
    use App\Support\Facturation\Money;
    use App\Support\Stock\Qty;
@endphp
@section('content')
    @include('admin.pages.stock._nav', ['titre' => $title, 'actif' => 'ordres'])

    <div class="fact-actions mb-3">
        <a class="tf-btn btn-stroke btn-sm" href="{{ route('admin.stock.ordres.index') }}"><i class="fas fa-arrow-left" aria-hidden="true"></i> Retour aux ordres</a>
        @can('update', $ordre)
            <form method="post" action="{{ route('admin.stock.ordres.valider', $ordre) }}" data-confirmer="Valider l’ordre ? Les matières seront sorties du stock{{ $ordre->article->suivre_ventes ? ' et le produit fini y entrera' : '' }}." data-confirmer-titre="Valider l’ordre" data-confirmer-bouton="Valider">
                @csrf<button type="submit" class="tf-btn btn-primary btn-sm"><i class="fas fa-check" aria-hidden="true"></i> Valider l’ordre</button>
            </form>
            <form method="post" action="{{ route('admin.stock.ordres.annuler', $ordre) }}" data-confirmer="Annuler ce brouillon ?" data-confirmer-titre="Annuler l’ordre" data-confirmer-bouton="Annuler le brouillon" data-danger>
                @csrf<button type="submit" class="tf-btn btn-stroke btn-sm">Annuler le brouillon</button>
            </form>
        @endcan
    </div>

    @error('stock')<div class="adm-alert adm-alert--danger mb-30" role="alert"><i class="fas fa-circle-exclamation" aria-hidden="true"></i><span>{{ $message }}</span></div>@enderror
    @error('statut')<div class="adm-alert adm-alert--danger mb-30" role="alert"><i class="fas fa-circle-exclamation" aria-hidden="true"></i><span>{{ $message }}</span></div>@enderror

    <section class="adm-card mb-30" aria-labelledby="res-titre">
        <h2 class="adm-card__title" id="res-titre">Ordre de fabrication</h2>
        <dl class="fact-kv">
            <dt>Statut</dt><dd><span class="adm-badge {{ ['brouillon' => 'adm-badge--muted', 'valide' => 'adm-badge--success', 'annule' => 'adm-badge--danger'][$ordre->statut] }}">{{ OrdreFabrication::STATUTS[$ordre->statut] }}</span></dd>
            <dt>Produit</dt><dd><a href="{{ route('admin.stock.articles.show', $ordre->article_id) }}">{{ $ordre->article->nom }}</a></dd>
            <dt>Quantité</dt><dd>{{ Qty::format($ordre->quantite) }} {{ $ordre->article->uniteStock->symbole }}</dd>
            <dt>Matières prises dans</dt><dd>{{ $ordre->emplacement->nom }}</dd>
            <dt>Prévu le</dt><dd>{{ $ordre->date_prevue?->format('d/m/Y') ?? '—' }}</dd>
            <dt>Commande boutique</dt><dd>{{ $ordre->commande ? 'n° ' . ($ordre->commande->Order_Number ?: $ordre->commande->id) : '—' }}</dd>
            <dt>Devis</dt><dd>{{ $ordre->document?->numero ?? '—' }}</dd>
            @if ($ordre->valide_le)<dt>Validé le</dt><dd>{{ $ordre->valide_le->format('d/m/Y H:i') }}</dd>@endif
            @if ($ordre->notes)<dt>Notes</dt><dd>{{ $ordre->notes }}</dd>@endif
        </dl>
    </section>

    <section class="adm-card mb-30" aria-labelledby="mat-titre">
        <h2 class="adm-card__title" id="mat-titre">{{ $ordre->estBrouillon() ? 'Matières nécessaires' : 'Matières consommées' }}</h2>
        @if ($ordre->estBrouillon() && $manques)
            <div class="adm-alert adm-alert--danger mb-3" role="alert"><i class="fas fa-triangle-exclamation" aria-hidden="true"></i><span>Matières insuffisantes : {{ implode(' ; ', $manques) }}.</span></div>
        @endif
        <div class="table-responsive">
            <table class="table fact-table align-middle">
                <caption class="adm-sr-only">Matières de l’ordre de fabrication</caption>
                <thead><tr><th scope="col">Matière</th><th scope="col" class="fact-num">Quantité</th>@unless ($ordre->estBrouillon())<th scope="col" class="fact-num">Coût unitaire</th><th scope="col" class="fact-num">Coût</th>@endunless</tr></thead>
                <tbody>
                    @if ($ordre->estBrouillon())
                        @foreach ($besoins as $b)
                            <tr><td><a href="{{ route('admin.stock.articles.show', $b['composant_id']) }}">{{ $b['article']->nom }}</a></td><td class="fact-num">{{ Qty::format($b['quantite']) }} {{ $b['article']->uniteStock->symbole }}@if ((float) $b['perte_pct'] > 0) <span class="text-muted">(dont {{ Qty::format($b['perte_pct']) }} % de perte)</span>@endif</td></tr>
                        @endforeach
                    @else
                        @forelse ($ordre->lignes as $l)
                            <tr><td><a href="{{ route('admin.stock.articles.show', $l->composant_id) }}">{{ $l->composant->nom }}</a></td><td class="fact-num">{{ Qty::format($l->quantite) }} {{ $l->composant->uniteStock->symbole }}</td><td class="fact-num">{{ Money::fcfa($l->cout_unitaire) }}</td><td class="fact-num">{{ Money::fcfa(Qty::valeur((string) $l->quantite, $l->cout_unitaire)) }}</td></tr>
                        @empty
                            <tr><td colspan="4" class="fact-vide">Aucune matière consommée.</td></tr>
                        @endforelse
                    @endif
                </tbody>
            </table>
        </div>
    </section>
@endsection

@push('post_scripts')
    <script src="{{ asset('backend/js/facturation/facturation.js') }}"></script>
@endpush
