@extends('admin.master', ['menu' => 'ventes', 'submenu' => 'facturation'])
@section('title', $title)
@php
    use App\Support\Facturation\Money;
    $g = $kpis['graphiques'];
@endphp
@section('content')
    @include('admin.pages.facturation._nav', ['titre' => 'Tableau de bord Facturation pro forma', 'actif' => 'dashboard'])

    <form method="get" class="d-flex align-items-center gap-2 mb-3">
        <label for="periode" class="form-label mb-0">Période</label>
        <select id="periode" name="periode" class="form-select" style="max-width:240px" data-auto-submit>
            @foreach ($periodes as $v => $l)<option value="{{ $v }}" @selected($periode === (string) $v)>{{ $l }}</option>@endforeach
        </select>
        <span class="text-muted">du {{ $debut->format('d/m/Y') }} au {{ $fin->format('d/m/Y') }}</span>
    </form>

    <section aria-labelledby="kpis-titre">
        <h2 id="kpis-titre" class="adm-sr-only">Indicateurs de facturation</h2>
        <div class="adm-kpis">
            <div class="adm-card adm-kpi">
                <span class="adm-kpi__label">Pro forma émises</span>
                <span class="adm-kpi__value">{{ Money::fcfa($kpis['facture_ttc']) }}</span>
                <span class="adm-kpi__hint">TTC, net d’avoirs · {{ Money::fcfa($kpis['facture_ht']) }} HT</span>
            </div>
            <div class="adm-card adm-kpi">
                <span class="adm-kpi__label">Encaissé</span>
                <span class="adm-kpi__value">{{ Money::fcfa($kpis['encaisse']) }}</span>
                <span class="adm-kpi__hint">Paiements reçus sur la période</span>
            </div>
            <div class="adm-card adm-kpi">
                <span class="adm-kpi__label">Impayés</span>
                <span class="adm-kpi__value">{{ Money::fcfa($kpis['impayes_montant']) }}</span>
                <a class="adm-kpi__hint" href="{{ route('admin.facturation.documents.index', 'factures') }}">{{ $kpis['impayes_nombre'] }} facture(s) pro forma à encaisser (à ce jour)</a>
            </div>
            <div class="adm-card adm-kpi {{ $kpis['retard_nombre'] ? 'adm-kpi--alert' : '' }}">
                <span class="adm-kpi__label">En retard</span>
                <span class="adm-kpi__value">{{ Money::fcfa($kpis['retard_montant']) }}</span>
                <a class="adm-kpi__hint" href="{{ route('admin.facturation.documents.index', ['segment' => 'factures', 'statut' => 'en_retard']) }}">{{ $kpis['retard_nombre'] }} facture(s) pro forma échue(s)</a>
            </div>
            <div class="adm-card adm-kpi">
                <span class="adm-kpi__label">Devis en cours</span>
                <span class="adm-kpi__value">{{ $kpis['devis_en_cours_nombre'] }}</span>
                <span class="adm-kpi__hint">{{ Money::fcfa($kpis['devis_en_cours_montant']) }} en attente de réponse</span>
            </div>
            <div class="adm-card adm-kpi">
                <span class="adm-kpi__label">Taux d’acceptation des devis</span>
                <span class="adm-kpi__value">{{ $kpis['taux_acceptation'] !== null ? str_replace('.', ',', (string) $kpis['taux_acceptation']) . ' %' : '—' }}</span>
                <span class="adm-kpi__hint">{{ $kpis['devis_decides'] > 0 ? $kpis['devis_acceptes'] . ' accepté(s) sur ' . $kpis['devis_decides'] . ' devis tranché(s)' : 'Aucun devis tranché sur la période' }}</span>
            </div>
        </div>
    </section>

    <div class="adm-grid">
        <section class="adm-card adm-col-8" aria-labelledby="g-mois">
            <h2 class="adm-card__title" id="g-mois">Pro forma émises et encaissé par mois (12 derniers mois)</h2>
            <div class="fact-chart"><canvas id="chart-mois" role="img" aria-label="Montants des factures pro forma émises et encaissés par mois, en FCFA. Le détail figure dans le tableau ci-dessous."></canvas></div>
            <details class="mt-3">
                <summary>Afficher les valeurs sous forme de tableau</summary>
                <div class="table-responsive">
                    <table class="table fact-table">
                        <caption class="adm-sr-only">Pro forma émises et encaissé par mois</caption>
                        <thead><tr><th scope="col">Mois</th><th scope="col" class="fact-num">Pro forma émises (TTC)</th><th scope="col" class="fact-num">Encaissé</th></tr></thead>
                        <tbody>@foreach ($g['mois'] as $m)<tr><td>{{ $m['label'] }}</td><td class="fact-num">{{ Money::fcfa($m['facture']) }}</td><td class="fact-num">{{ Money::fcfa($m['encaisse']) }}</td></tr>@endforeach</tbody>
                    </table>
                </div>
            </details>
        </section>
        <section class="adm-card adm-col-4" aria-labelledby="g-modes">
            <h2 class="adm-card__title" id="g-modes">Encaissements par mode</h2>
            @if ($g['modes'])
                <div class="fact-chart"><canvas id="chart-modes" role="img" aria-label="Répartition des encaissements par mode de paiement. Valeurs listées sous le graphique."></canvas></div>
                <ul class="fact-legende">@foreach ($g['modes'] as $mode => $total)<li>{{ $mode }} : <strong>{{ Money::fcfa($total) }}</strong></li>@endforeach</ul>
            @else
                <p class="fact-vide">Aucun paiement sur la période.</p>
            @endif
        </section>
        <section class="adm-card adm-col-6" aria-labelledby="g-statuts">
            <h2 class="adm-card__title" id="g-statuts">Factures pro forma par statut</h2>
            @if ($g['statuts'])
                <div class="fact-chart"><canvas id="chart-statuts" role="img" aria-label="Nombre de factures pro forma par statut. Valeurs listées sous le graphique."></canvas></div>
                <ul class="fact-legende">@foreach ($g['statuts'] as $statut => $n)<li>{{ $statut }} : <strong>{{ $n }}</strong></li>@endforeach</ul>
            @else
                <p class="fact-vide">Aucune facture pro forma émise pour le moment.</p>
            @endif
        </section>
        <section class="adm-card adm-col-6" aria-labelledby="g-rappel">
            <h2 class="adm-card__title" id="g-rappel">À savoir</h2>
            <ul class="adm-list">
                <li><span>Pro forma émises</span><span>factures pro forma émises moins avoirs émis, selon la date d’émission</span></li>
                <li><span>Encaissé</span><span>paiements enregistrés, selon leur date</span></li>
                <li><span>Impayés, en retard</span><span>situation à ce jour, indépendante de la période</span></li>
                <li><span>Taux d’acceptation</span><span>devis acceptés ÷ devis acceptés, refusés ou expirés</span></li>
            </ul>
        </section>
    </div>

    <script type="application/json" id="fact-data">@json($g)</script>
@endsection

@push('post_scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <script src="{{ asset('backend/js/facturation/dashboard.js') }}"></script>
@endpush
