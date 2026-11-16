@extends('admin.master')
@section('title', $title)
@php
    use App\Models\Stock\Article as A;
    use App\Support\Facturation\Money;
    use App\Support\Stock\Qty;
@endphp
@section('content')
    @include('admin.pages.stock._nav', ['titre' => $title, 'actif' => 'reappro'])

    @error('articles')<div class="adm-alert adm-alert--danger mb-30" role="alert"><i class="fas fa-circle-exclamation" aria-hidden="true"></i><span>{{ $message }}</span></div>@enderror

    @if ($groupes->isEmpty() && $autres->isEmpty())
        <section class="adm-card"><p class="fact-vide mb-0">Aucun article n’est sous son seuil : rien à réapprovisionner pour le moment.</p></section>
    @endif

    @if ($groupes->isNotEmpty())
        <form method="post" action="{{ route('admin.stock.reappro.store') }}" novalidate>
            @csrf
            <p class="stk-sous-titre">Quantité suggérée = quantité cible − stock − déjà en commande, convertie en unité d’achat. Le prix est celui du fournisseur préféré (à défaut, le moins cher, tant que sa validité n’est pas dépassée). Cochez les articles à commander : un brouillon de bon de commande est créé par fournisseur.</p>
            @foreach ($groupes as $fournisseurId => $groupe)
                @php $f = $groupe['fournisseur']; $total = $groupe['lignes']->sum('total_ligne'); @endphp
                <section class="adm-card stk-groupe" aria-labelledby="groupe-{{ $fournisseurId }}">
                    <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-2">
                        <h2 class="adm-card__title mb-0" id="groupe-{{ $fournisseurId }}"><a href="{{ route('admin.stock.fournisseurs.show', $f) }}">{{ $f->raison_sociale }}</a></h2>
                        <span>Total estimé : <strong>{{ Money::fcfa($total) }}</strong></span>
                    </div>
                    <div class="table-responsive">
                        <table class="table fact-table align-middle stk-table">
                            <caption class="adm-sr-only">Articles à commander chez {{ $f->raison_sociale }}</caption>
                            <thead><tr>
                                <th scope="col"><input type="checkbox" data-cocher-groupe="{{ $fournisseurId }}" aria-label="Tout cocher pour {{ $f->raison_sociale }}" checked></th>
                                <th scope="col">Article</th><th scope="col">État</th><th scope="col" class="fact-num">Stock</th><th scope="col" class="fact-num d-none d-md-table-cell">En commande</th>
                                <th scope="col" class="fact-num">À commander</th><th scope="col" class="fact-num d-none d-md-table-cell">Prix d’achat</th><th scope="col" class="fact-num">Total</th>
                            </tr></thead>
                            <tbody>
                                @foreach ($groupe['lignes'] as $p)
                                    @php $a = $p['article']; $uAchat = ($a->uniteAchat ?? $a->uniteStock)->symbole; @endphp
                                    <tr>
                                        <td><input type="checkbox" name="articles[]" value="{{ $a->id }}" data-groupe="{{ $fournisseurId }}" id="art-{{ $a->id }}" checked><label class="adm-sr-only" for="art-{{ $a->id }}">Commander {{ $a->nom }}</label></td>
                                        <td><a href="{{ route('admin.stock.articles.show', $a) }}">{{ $a->nom }}</a><div class="small text-muted">{{ $a->reference }}</div></td>
                                        <td><span class="adm-badge {{ A::classeEtat($p['etat']) }}">{{ A::ETATS[$p['etat']] }}</span></td>
                                        <td class="fact-num">{{ Qty::format($p['total']) }} {{ $a->uniteStock->symbole }}</td>
                                        <td class="fact-num d-none d-md-table-cell">{{ Qty::format($p['en_commande']) }}</td>
                                        <td class="fact-num"><strong>{{ Qty::format($p['quantite_achat']) }} {{ $uAchat }}</strong></td>
                                        <td class="fact-num d-none d-md-table-cell">{{ Money::fcfa($p['prix']->prix_unitaire) }}</td>
                                        <td class="fact-num">{{ Money::fcfa($p['total_ligne']) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>
            @endforeach
            @can('achats-create')<div class="fact-bar"><span class="text-muted">Les brouillons créés sont à vérifier puis à émettre.</span><button type="submit" class="tf-btn btn-primary"><i class="fas fa-file-invoice" aria-hidden="true"></i> Créer le bon de commande</button></div>@endcan
        </form>
    @endif

    @if ($autres->isNotEmpty())
        <section class="adm-card mt-4" aria-labelledby="autres-titre">
            <h2 class="adm-card__title" id="autres-titre">Sous le seuil mais non commandables</h2>
            <p class="stk-sous-titre">Pas de fournisseur avec un prix valide, ou déjà couvert par une commande en cours.</p>
            <div class="table-responsive">
                <table class="table fact-table align-middle">
                    <caption class="adm-sr-only">Articles sous le seuil non commandables</caption>
                    <thead><tr><th scope="col">Article</th><th scope="col">État</th><th scope="col" class="fact-num">Stock</th><th scope="col" class="fact-num">En commande</th><th scope="col">Pourquoi</th></tr></thead>
                    <tbody>
                        @foreach ($autres as $p)
                            @php $a = $p['article']; @endphp
                            <tr>
                                <td><a href="{{ route('admin.stock.articles.show', $a) }}">{{ $a->nom }}</a><div class="small text-muted">{{ $a->reference }}</div></td>
                                <td><span class="adm-badge {{ A::classeEtat($p['etat']) }}">{{ A::ETATS[$p['etat']] }}</span></td>
                                <td class="fact-num">{{ Qty::format($p['total']) }} {{ $a->uniteStock->symbole }}</td>
                                <td class="fact-num">{{ Qty::format($p['en_commande']) }}</td>
                                <td>@if (! Qty::estPositif($p['suggere']))Déjà couvert par une commande en cours @elseif (! $p['fournisseur'])Aucun fournisseur avec un prix valide : <a href="{{ route('admin.stock.articles.show', $a) }}">renseigner un prix</a>@else Quantité à commander nulle @endif</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif
@endsection

@push('post_scripts')
    <script src="{{ asset('backend/js/stock/stock.js') }}"></script>
@endpush
