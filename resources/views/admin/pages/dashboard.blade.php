@extends('admin.master', ['menu' => 'dashboard'])
@section('title', $title)
@php
    use App\Support\Crm\Format;
    $n = fn ($v) => number_format($v, 0, ',', ' ');
    $periodes = [7 => '7 jours', 30 => '30 jours', 90 => '90 jours'];
    $seoProblemes = collect($seoCouverture['pages'])->filter(fn ($p) => $p['problemes'])->count();
    $prod = $seoCouverture['produits'];
@endphp
@section('content')
    <div class="breadcrumb__content">
        <div class="breadcrumb__content__left">
            <div class="breadcrumb__title"><h2>{{ __('Dashboard') }}</h2></div>
        </div>
        <form method="get" class="d-flex align-items-center gap-2">
            <label for="periode" class="form-label mb-0">Période</label>
            <select id="periode" name="periode" class="form-select" data-auto-submit>
                @foreach ($periodes as $v => $l)
                    <option value="{{ $v }}" {{ $days === $v ? 'selected' : '' }}>{{ $l }}</option>
                @endforeach
            </select>
        </form>
    </div>

    @if ($stockAlertes && $stockAlertes['total'] > 0)
        <div class="adm-alert mb-30" role="status"><i class="fas fa-boxes-stacked" aria-hidden="true"></i>
            <span>Stock : <strong>{{ $stockAlertes['articles'] }}</strong> article(s) à réapprovisionner dont {{ $stockAlertes['ruptures'] }} en rupture, <strong>{{ $stockAlertes['bons'] }}</strong> bon(s) de commande en retard, {{ $stockAlertes['prix'] }} prix fournisseur à renégocier.
                <a href="{{ route('admin.stock.dashboard') }}">Ouvrir le tableau de bord Stock</a></span></div>
    @endif

    <section aria-labelledby="kpis-titre">
        <h2 id="kpis-titre" class="adm-sr-only">Indicateurs clés sur {{ $days }} jours</h2>
        <div class="adm-kpis">
            <div class="adm-card adm-kpi">
                <span class="adm-kpi__label">Commandes</span>
                <span class="adm-kpi__value">{{ $n($kpis['commandes']) }}</span>
                <span class="adm-kpi__hint">{{ $n($kpis['commandes_en_attente']) }} en attente de traitement</span>
            </div>
            <div class="adm-card adm-kpi">
                <span class="adm-kpi__label">Chiffre d’affaires</span>
                <span class="adm-kpi__value">{{ Format::fcfa($kpis['chiffre_affaires']) }}</span>
                <span class="adm-kpi__hint">Hors commandes annulées, retournées ou non payées</span>
            </div>
            <div class="adm-card adm-kpi">
                <span class="adm-kpi__label">Panier moyen</span>
                <span class="adm-kpi__value">{{ Format::fcfa($kpis['panier_moyen']) }}</span>
                <span class="adm-kpi__hint">Sur les commandes comptabilisées</span>
            </div>
            <div class="adm-card adm-kpi">
                <span class="adm-kpi__label">Nouveaux clients</span>
                <span class="adm-kpi__value">{{ $n($kpis['nouveaux_clients']) }}</span>
                <span class="adm-kpi__hint">Comptes créés sur la période</span>
            </div>
            @can('crm-list')
                <div class="adm-card adm-kpi {{ $kpis['avis_a_moderer'] ? 'adm-kpi--alert' : '' }}">
                    <span class="adm-kpi__label">Avis à modérer</span>
                    <span class="adm-kpi__value">{{ $n($kpis['avis_a_moderer']) }}</span>
                    <a class="adm-kpi__hint" href="{{ route('admin.reviews.index') }}">Ouvrir la modération</a>
                </div>
            @endcan
            @can('crm-relance-list')
                <div class="adm-card adm-kpi {{ $kpis['relances_en_retard'] ? 'adm-kpi--alert' : '' }}">
                    <span class="adm-kpi__label">Relances en retard</span>
                    <span class="adm-kpi__value">{{ $n($kpis['relances_en_retard']) }}</span>
                    <a class="adm-kpi__hint" href="{{ route('admin.crm.relances.index') }}">Voir les relances</a>
                </div>
            @endcan
        </div>
    </section>

    @if ($kpis['avis_a_moderer'] || $kpis['relances_en_retard'] || $kpis['commandes_en_attente'])
        <section class="adm-alert-list mb-30" aria-label="Alertes">
            @if ($kpis['commandes_en_attente'])
                <div class="adm-alert"><i class="fas fa-box" aria-hidden="true"></i><span>{{ $n($kpis['commandes_en_attente']) }} commande(s) en attente. <a href="{{ route('admin.orders', 'pending') }}">Les traiter</a></span></div>
            @endif
            @if ($kpis['relances_en_retard'])
                <div class="adm-alert adm-alert--danger"><i class="fas fa-bell" aria-hidden="true"></i><span>{{ $n($kpis['relances_en_retard']) }} relance(s) client en retard. <a href="{{ route('admin.crm.relances.index') }}">Les traiter</a></span></div>
            @endif
            @if ($kpis['avis_a_moderer'])
                <div class="adm-alert"><i class="fas fa-star" aria-hidden="true"></i><span>{{ $n($kpis['avis_a_moderer']) }} avis client(s) à modérer. <a href="{{ route('admin.reviews.index') }}">Modérer</a></span></div>
            @endif
        </section>
    @endif

    <div class="adm-grid">
        <section class="adm-card adm-col-8" aria-labelledby="g-ventes">
            <h2 class="adm-card__title" id="g-ventes">Ventes sur {{ $days }} jours (FCFA)</h2>
            <div class="adm-chart"><canvas id="chartVentes" role="img" aria-label="Chiffre d’affaires par jour en FCFA"></canvas></div>
        </section>
        <section class="adm-card adm-col-4" aria-labelledby="g-statuts">
            <h2 class="adm-card__title" id="g-statuts">Commandes par statut</h2>
            <div class="adm-chart"><canvas id="chartStatuts" role="img" aria-label="Répartition des commandes par statut"></canvas></div>
        </section>
        <section class="adm-card adm-col-12" aria-labelledby="g-clics">
            <h2 class="adm-card__title" id="g-clics">Clics WhatsApp et appels par jour</h2>
            <div class="adm-chart"><canvas id="chartClics" role="img" aria-label="Clics WhatsApp et appels par jour"></canvas></div>
        </section>
    </div>

    <section class="adm-card mb-30" aria-labelledby="g-commandes">
        <div class="item-title">
            <h2 class="adm-card__title mb-0" id="g-commandes">Dernières commandes</h2>
            @can('order-list')
                <a class="tf-btn btn-stroke" href="{{ route('admin.orders', 'all') }}">Toutes les commandes</a>
            @endcan
        </div>
        <div class="customers__table">
            <table class="table-style">
                <caption class="adm-sr-only">Dernières commandes</caption>
                <thead>
                    <tr><th scope="col">Commande</th><th scope="col">Client</th><th scope="col">Date</th><th scope="col">Statut</th><th scope="col" class="text-end">Total</th></tr>
                </thead>
                <tbody>
                    @forelse ($dernieresCommandes as $o)
                        <tr>
                            <td>{{ $o->Order_Number }}</td>
                            <td>{{ $o->user->name ?? 'Invité' }}</td>
                            <td>{{ $o->created_at->format('d/m/Y H:i') }}</td>
                            <td><span class="adm-badge adm-badge--primary">{{ $statutLabels[$o->Order_Status] ?? '—' }}</span></td>
                            <td class="text-end">{{ Format::fcfa($o->Grand_Total) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-muted">Aucune commande pour le moment.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="adm-card mb-30" aria-labelledby="seo-titre">
        <div class="item-title">
            <h2 class="adm-card__title mb-0" id="seo-titre">SEO Analytics (contrôles internes)</h2>
            @can('crm-list')
                <a class="tf-btn btn-stroke" href="{{ route('admin.click_stats') }}">Statistiques de clics</a>
            @endcan
        </div>
        <div class="adm-grid mb-0">
            <div class="adm-col-4">
                <h3 class="h6">Couverture des méta</h3>
                <ul class="adm-list">
                    <li><span>Pages principales à corriger</span><strong>{{ $seoProblemes }} / {{ count($seoCouverture['pages']) }}</strong></li>
                    <li><span>Produits actifs</span><strong>{{ $n($prod['total']) }}</strong></li>
                    <li><span>Description trop courte (moins de {{ \App\Support\Admin\SeoAudit::DESC_MIN }} car.)</span><strong>{{ $n($prod['sansDescription']) }}</strong></li>
                    <li><span>Titre trop long (plus de {{ \App\Support\Admin\SeoAudit::TITLE_MAX }} car.)</span><strong>{{ $n($prod['titresLongs']) }}</strong></li>
                </ul>
                @foreach ($seoCouverture['pages'] as $p)
                    @if ($p['problemes'])
                        <p class="mb-1 mt-2"><a href="{{ route('admin.manage_seo', $p['slug']) }}">{{ $p['label'] }}</a> : {{ implode(' ; ', $p['problemes']) }}.</p>
                    @endif
                @endforeach
            </div>
            <div class="adm-col-4">
                <h3 class="h6">Pages les plus cliquées ({{ $days }} jours)</h3>
                @if ($seoPages->isEmpty())
                    <p class="text-muted">Aucun clic enregistré sur la période.</p>
                @else
                    <ul class="adm-list">
                        @foreach ($seoPages as $page)
                            <li><span class="text-break">{{ $page->page }}</span><strong>{{ $n($page->total) }}</strong></li>
                        @endforeach
                    </ul>
                @endif
            </div>
            <div class="adm-col-4">
                <h3 class="h6">Indexation</h3>
                <ul class="adm-list">
                    <li><span>Sitemap</span>
                        @if ($seoIndexation['sitemap_urls'] === null)
                            <span class="adm-badge adm-badge--danger">Indisponible</span>
                        @else
                            <span class="adm-badge adm-badge--success">{{ $n($seoIndexation['sitemap_urls']) }} URL</span>
                        @endif
                    </li>
                    <li><span>robots.txt</span>
                        <span class="adm-badge {{ $seoIndexation['robots_ok'] && ! $seoIndexation['robots_bloque_tout'] ? 'adm-badge--success' : 'adm-badge--danger' }}">{{ $seoIndexation['robots_bloque_tout'] ? 'Bloque tout le site' : ($seoIndexation['robots_ok'] ? 'Présent' : 'Absent') }}</span>
                    </li>
                    <li><span>Sitemap déclaré dans robots.txt</span>
                        <span class="adm-badge {{ $seoIndexation['robots_sitemap'] ? 'adm-badge--success' : 'adm-badge--warning' }}">{{ $seoIndexation['robots_sitemap'] ? 'Oui' : 'Non' }}</span>
                    </li>
                </ul>
            </div>
        </div>
        <p class="adm-note mt-3 mb-0">Les positions de mots-clés et les backlinks ne sont pas affichés : ils nécessitent la connexion à Google Search Console ou à un outil externe, qui n’est pas encore configuré. Aucune donnée n’est estimée.</p>
    </section>

    <script type="application/json" id="adm-dashboard-data">@json($charts)</script>
@endsection

@push('post_scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <script src="{{ asset('backend/js/admin/dashboard.js') }}"></script>
@endpush
