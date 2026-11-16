@extends('admin.master')
@section('title', $title)
@php
    use App\Support\Facturation\Money;
    use App\Models\Facturation\Paiement;
    $libellesPeriode = ['jour' => 'Aujourd’hui', '7' => '7 derniers jours', '30' => '30 derniers jours'];
    $graphiques = [
        'jours' => array_map(fn ($j) => ['label' => \Carbon\Carbon::parse($j['jour'])->format('d/m'), 'total' => $j['total']], $kpis['par_jour']),
        'modes' => collect($kpis['par_mode'])->mapWithKeys(fn ($v, $m) => [Paiement::MODES[$m] ?? $m => $v])->all(),
    ];
@endphp
@section('content')
    @include('admin.pages.caisse._nav', ['titre' => $title, 'actif' => 'dashboard'])

    <form method="get" class="fact-filtres" aria-label="Période et point de vente">
        <div class="tf-field">
            <label for="f-periode">Période</label>
            <select id="f-periode" name="periode">@foreach ($libellesPeriode as $cle => $l)<option value="{{ $cle }}" @selected($periode === (string) $cle)>{{ $l }}</option>@endforeach</select>
        </div>
        <div class="tf-field">
            <label for="f-pv">Point de vente</label>
            <select id="f-pv" name="point_vente_id"><option value="">Tous</option>@foreach ($pointsVente as $pv)<option value="{{ $pv->id }}" @selected($pointVenteId === $pv->id)>{{ $pv->nom }}</option>@endforeach</select>
        </div>
        <button type="submit" class="tf-btn btn-primary">Afficher</button>
    </form>

    <section aria-labelledby="kpis-titre">
        <h2 id="kpis-titre" class="adm-sr-only">Indicateurs de la caisse</h2>
        <div class="adm-kpis">
            <div class="adm-card adm-kpi"><span class="adm-kpi__label">Ventes</span><span class="adm-kpi__value">{{ $kpis['ventes'] }}</span><span class="adm-kpi__hint">{{ $libellesPeriode[$periode] }}</span></div>
            <div class="adm-card adm-kpi"><span class="adm-kpi__label">Chiffre d’affaires encaissé</span><span class="adm-kpi__value">{{ Money::fcfa($kpis['total_ttc']) }}</span><span class="adm-kpi__hint">TTC, avant retours</span></div>
            <div class="adm-card adm-kpi"><span class="adm-kpi__label">Panier moyen</span><span class="adm-kpi__value">{{ Money::fcfa($kpis['panier_moyen']) }}</span><span class="adm-kpi__hint">Total ÷ nombre de ventes</span></div>
            <div class="adm-card adm-kpi {{ $kpis['retours_nombre'] ? 'adm-kpi--alert' : '' }}"><span class="adm-kpi__label">Retours</span><span class="adm-kpi__value">{{ $kpis['retours_nombre'] }}</span><span class="adm-kpi__hint">{{ Money::fcfa($kpis['retours_montant']) }} remboursés</span></div>
            <div class="adm-card adm-kpi"><span class="adm-kpi__label">Ventes saisies hors ligne</span><span class="adm-kpi__value">{{ $kpis['ventes_hors_ligne'] }}</span><span class="adm-kpi__hint">Déjà reçues par le serveur</span></div>
            <div class="adm-card adm-kpi {{ $kpis['ventes_avec_avertissement'] ? 'adm-kpi--alert' : '' }}"><span class="adm-kpi__label">Ventes avec avertissement</span><span class="adm-kpi__value">{{ $kpis['ventes_avec_avertissement'] }}</span><span class="adm-kpi__hint">Stock insuffisant, prix modifié…</span></div>
        </div>
    </section>

    <div class="adm-grid">
        <section class="adm-card adm-col-8" aria-labelledby="g-jours">
            <h2 class="adm-card__title" id="g-jours">Ventes par jour (FCFA)</h2>
            @if ($graphiques['jours'])
                <div class="fact-chart"><canvas id="chart-jours" role="img" aria-label="Chiffre d’affaires encaissé par jour, en FCFA. Les valeurs figurent aussi dans la liste des ventes."></canvas></div>
            @else
                <p class="fact-vide">Aucune vente sur la période.</p>
            @endif
        </section>
        <section class="adm-card adm-col-4" aria-labelledby="g-modes">
            <h2 class="adm-card__title" id="g-modes">Encaissé par mode</h2>
            @if ($graphiques['modes'])
                <div class="fact-chart"><canvas id="chart-modes" role="img" aria-label="Répartition de l’encaissement par mode de paiement. Valeurs listées sous le graphique."></canvas></div>
                <ul class="fact-legende">@foreach ($graphiques['modes'] as $mode => $v)<li>{{ $mode }} : <strong>{{ Money::fcfa($v) }}</strong></li>@endforeach</ul>
            @else
                <p class="fact-vide">Aucun encaissement sur la période.</p>
            @endif
        </section>

        <section class="adm-card adm-col-6" aria-labelledby="g-top">
            <h2 class="adm-card__title" id="g-top">Produits les plus vendus</h2>
            @if ($kpis['top_produits'])
                <div class="table-responsive"><table class="table fact-table"><caption class="adm-sr-only">Top des produits vendus sur la période</caption>
                    <thead><tr><th scope="col">Produit</th><th scope="col" class="fact-num">Quantité</th><th scope="col" class="fact-num">Total HT</th></tr></thead>
                    <tbody>@foreach ($kpis['top_produits'] as $p)<tr><td>{{ $p['designation'] }}</td><td class="fact-num">{{ $p['quantite'] }}</td><td class="fact-num">{{ Money::fcfa($p['total']) }}</td></tr>@endforeach</tbody></table></div>
            @else
                <p class="fact-vide">Aucune vente sur la période.</p>
            @endif
        </section>
        <section class="adm-card adm-col-6" aria-labelledby="g-ecarts">
            <h2 class="adm-card__title" id="g-ecarts">Écarts de caisse</h2>
            @if ($kpis['ecarts']->isNotEmpty())
                <div class="table-responsive"><table class="table fact-table"><caption class="adm-sr-only">Sessions clôturées avec un écart</caption>
                    <thead><tr><th scope="col">Rapport Z</th><th scope="col">Point de vente</th><th scope="col" class="fact-num">Écart</th></tr></thead>
                    <tbody>@foreach ($kpis['ecarts'] as $s)<tr><td><a href="{{ route('admin.caisse.sessions.show', $s) }}">{{ $s->numero_z }}</a></td><td>{{ $s->pointVente?->nom }}</td><td class="fact-num {{ $s->ecart < 0 ? 'fact-retard' : '' }}">{{ Money::fcfa($s->ecart) }}</td></tr>@endforeach</tbody></table></div>
            @else
                <p class="fact-vide">Aucun écart de caisse sur la période.</p>
            @endif
        </section>
        <section class="adm-card adm-col-12" aria-labelledby="g-sync">
            <h2 class="adm-card__title" id="g-sync">Synchronisation des appareils</h2>
            <p class="mb-1">Sessions ouvertes en ce moment : <strong>{{ $kpis['sessions_ouvertes'] }}</strong>.</p>
            <p class="mb-0 text-muted">Les ventes réalisées hors ligne et pas encore envoyées n’existent que sur l’appareil de caisse : le serveur ne peut pas les compter. Leur nombre s’affiche sur l’écran de caisse (pastille à côté de « Synchroniser ») et la clôture de la caisse est bloquée tant qu’il en reste.</p>
        </section>
    </div>

    <script type="application/json" id="caisse-data">@json($graphiques)</script>
@endsection

@push('post_scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <script src="{{ asset('backend/js/caisse/dashboard.js') }}"></script>
@endpush
