@extends('admin.master')
@section('title', $title)
@php
    use App\Support\Facturation\Money;
    use App\Support\Stock\Qty;
    $g = $kpis['graphiques'];
@endphp
@section('content')
    @include('admin.pages.stock._nav', ['titre' => $title, 'actif' => 'dashboard'])

    <section aria-labelledby="kpis-titre">
        <h2 id="kpis-titre" class="adm-sr-only">Indicateurs du stock</h2>
        <div class="adm-kpis">
            <div class="adm-card adm-kpi">
                <span class="adm-kpi__label">Valeur du stock</span>
                <span class="adm-kpi__value">{{ Money::fcfa($kpis['valeur']) }}</span>
                <span class="adm-kpi__hint">Au coût moyen pondéré · {{ $kpis['articles_actifs'] }} article(s) actif(s)</span>
            </div>
            <div class="adm-card adm-kpi {{ $kpis['sous_seuil'] ? 'adm-kpi--alert' : '' }}">
                <span class="adm-kpi__label">Articles sous le seuil</span>
                <span class="adm-kpi__value">{{ $kpis['sous_seuil'] }}</span>
                @can('achats-reorder')<a class="adm-kpi__hint" href="{{ route('admin.stock.reappro.index') }}">Sous le seuil minimum ou le point de commande</a>@else<span class="adm-kpi__hint">Sous le seuil minimum ou le point de commande</span>@endcan
            </div>
            <div class="adm-card adm-kpi {{ $kpis['ruptures'] ? 'adm-kpi--alert' : '' }}">
                <span class="adm-kpi__label">Ruptures</span>
                <span class="adm-kpi__value">{{ $kpis['ruptures'] }}</span>
                <a class="adm-kpi__hint" href="{{ route('admin.stock.articles.index', ['etat' => 'rupture']) }}">Articles surveillés à zéro</a>
            </div>
            <div class="adm-card adm-kpi">
                <span class="adm-kpi__label">Bons de commande en cours</span>
                <span class="adm-kpi__value">{{ $kpis['bons_en_cours'] }}</span>
                <span class="adm-kpi__hint">{{ Money::fcfa($kpis['bons_en_cours_montant']) }} attendus</span>
            </div>
            <div class="adm-card adm-kpi {{ $kpis['bons_en_retard'] ? 'adm-kpi--alert' : '' }}">
                <span class="adm-kpi__label">Bons en retard</span>
                <span class="adm-kpi__value">{{ $kpis['bons_en_retard'] }}</span>
                <a class="adm-kpi__hint" href="{{ route('admin.stock.bons.index', ['statut' => 'en_retard']) }}">Livraison prévue dépassée</a>
            </div>
            <div class="adm-card adm-kpi {{ $kpis['prix_expires'] ? 'adm-kpi--alert' : '' }}">
                <span class="adm-kpi__label">Prix fournisseur expirés</span>
                <span class="adm-kpi__value">{{ $kpis['prix_expires'] }}</span>
                <span class="adm-kpi__hint">Validité dépassée : à renégocier</span>
            </div>
        </div>
    </section>

    <div class="adm-grid">
        <section class="adm-card adm-col-8" aria-labelledby="g-flux">
            <h2 class="adm-card__title" id="g-flux">Entrées et sorties des 30 derniers jours (valeur en FCFA)</h2>
            <div class="fact-chart"><canvas id="chart-flux" role="img" aria-label="Valeur des entrées et des sorties de stock par jour sur 30 jours, en FCFA. Les mouvements récents figurent dans le tableau plus bas."></canvas></div>
            <p class="stk-sous-titre mt-2 mb-0">Quantité × coût moyen de chaque mouvement ; les transferts entre emplacements sont exclus.</p>
        </section>
        <section class="adm-card adm-col-4" aria-labelledby="g-cat">
            <h2 class="adm-card__title" id="g-cat">Valeur du stock par catégorie</h2>
            @if ($g['categories'])
                <div class="fact-chart"><canvas id="chart-categories" role="img" aria-label="Répartition de la valeur du stock par catégorie. Valeurs listées sous le graphique."></canvas></div>
                <ul class="fact-legende">@foreach ($g['categories'] as $categorie => $valeur)<li>{{ $categorie }} : <strong>{{ Money::fcfa($valeur) }}</strong></li>@endforeach</ul>
            @else
                <p class="fact-vide">Aucun stock valorisé pour le moment. Enregistrez des entrées d’articles pour voir la répartition.</p>
            @endif
        </section>

        <section class="adm-card adm-col-6" aria-labelledby="g-bas">
            <h2 class="adm-card__title" id="g-bas">Emplacements sous leur seuil</h2>
            @if ($niveauxBas->isEmpty())
                <p class="fact-vide">Aucun emplacement sous son seuil propre.</p>
            @else
                <div class="table-responsive">
                    <table class="table fact-table">
                        <caption class="adm-sr-only">Niveaux sous le seuil de leur emplacement</caption>
                        <thead><tr><th scope="col">Article</th><th scope="col">Emplacement</th><th scope="col" class="fact-num">Quantité</th><th scope="col" class="fact-num">Seuil</th></tr></thead>
                        <tbody>
                            @foreach ($niveauxBas as $n)
                                <tr>
                                    <td><a href="{{ route('admin.stock.articles.show', $n->article_id) }}">{{ $n->article->nom }}</a></td>
                                    <td>{{ $n->emplacement->nom }}</td>
                                    <td class="fact-num stk-neg">{{ Qty::format($n->quantite) }} {{ $n->article->uniteStock->symbole }}</td>
                                    <td class="fact-num">{{ Qty::format($n->seuil_minimum) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <section class="adm-card adm-col-6" aria-labelledby="g-recents">
            <h2 class="adm-card__title" id="g-recents">Derniers mouvements</h2>
            @if ($kpis['recents']->isEmpty())
                <p class="fact-vide">Aucun mouvement enregistré pour le moment.</p>
            @else
                <div class="table-responsive">
                    <table class="table fact-table">
                        <caption class="adm-sr-only">Mouvements de stock récents</caption>
                        <thead><tr><th scope="col">Date</th><th scope="col">Article</th><th scope="col">Type</th><th scope="col" class="fact-num">Quantité</th></tr></thead>
                        <tbody>
                            @foreach ($kpis['recents'] as $m)
                                <tr>
                                    <td>{{ $m->date_mouvement->format('d/m H:i') }}</td>
                                    <td><a href="{{ route('admin.stock.articles.show', $m->article_id) }}">{{ $m->article->nom }}</a><div class="small text-muted">{{ $m->emplacement->nom }}</div></td>
                                    <td>{{ $m->libelleType() }}</td>
                                    <td class="fact-num {{ Qty::estNegatif((string) $m->quantite) ? 'stk-neg' : 'stk-pos' }}">{{ Qty::estPositif((string) $m->quantite) ? '+' : '' }}{{ Qty::format($m->quantite) }} {{ $m->article->uniteStock->symbole }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <a class="tf-btn btn-stroke btn-sm mt-2" href="{{ route('admin.stock.mouvements.index') }}">Voir tout le journal</a>
            @endif
        </section>
    </div>

    <script type="application/json" id="stock-data">@json($g)</script>
@endsection

@push('post_scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <script src="{{ asset('backend/js/stock/dashboard.js') }}"></script>
@endpush
