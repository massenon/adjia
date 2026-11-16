@extends('admin.master', ['menu' => 'crm', 'submenu' => 'crm_dashboard'])
@section('title', $title)
@php
    use App\Support\Crm\Format;
    $n = fn ($v) => number_format($v, 0, ',', ' ');
@endphp
@section('content')
    @include('admin.pages.crm._nav', ['titre' => 'Tableau de bord CRM', 'actif' => 'dashboard'])

    <form method="get" class="bg-style p-3 mb-30 d-flex flex-wrap gap-3 align-items-end">
        <div>
            <label for="periode" class="form-label">Période (nouveaux clients, conversion)</label>
            <select id="periode" name="periode" class="form-select" onchange="this.form.submit()">
                @foreach ([7 => '7 derniers jours', 30 => '30 derniers jours', 90 => '90 derniers jours', 365 => '12 derniers mois'] as $v => $l)
                    <option value="{{ $v }}" {{ $stats['jours'] === $v ? 'selected' : '' }}>{{ $l }}</option>
                @endforeach
            </select>
        </div>
    </form>

    <div class="row">
        <div class="col-6 col-xl-3 mb-30"><div class="bg-style crm-kpi"><p class="mb-1 text-muted">Nouveaux clients</p><div class="valeur">{{ $n($stats['nouveaux_clients']) }}</div><small class="text-muted">sur {{ $n($stats['clients_total']) }} clients</small></div></div>
        <div class="col-6 col-xl-3 mb-30"><div class="bg-style crm-kpi"><p class="mb-1 text-muted">Pipeline ouvert</p><div class="valeur">{{ Format::fcfa($stats['pipeline_total']) }}</div><small class="text-muted">{{ $n($stats['pipeline_nombre']) }} opportunité(s) · pondéré {{ Format::fcfa($stats['pipeline_pondere']) }}</small></div></div>
        <div class="col-6 col-xl-3 mb-30"><div class="bg-style crm-kpi"><p class="mb-1 text-muted">Taux de conversion</p><div class="valeur">{{ $stats['taux_conversion'] === null ? '—' : number_format($stats['taux_conversion'], 1, ',', ' ') . ' %' }}</div><small class="text-muted">{{ $stats['gagnees'] }} gagnée(s) / {{ $stats['gagnees'] + $stats['perdues'] }} clôturée(s)</small></div></div>
        <div class="col-6 col-xl-3 mb-30"><div class="bg-style crm-kpi"><p class="mb-1 text-muted">Relances en retard</p><div class="valeur {{ $stats['relances_en_retard'] ? 'text-danger' : '' }}">{{ $n($stats['relances_en_retard']) }}</div><small class="text-muted">{{ $n($stats['relances_aujourdhui']) }} à faire aujourd’hui</small></div></div>
    </div>

    <div class="row">
        <div class="col-lg-6 mb-30"><div class="bg-style p-3 h-100"><h6>Sources d’acquisition</h6><div class="crm-graphique"><canvas id="graphSources" aria-label="Répartition des clients par source" role="img"></canvas></div></div></div>
        <div class="col-lg-6 mb-30"><div class="bg-style p-3 h-100"><h6>Pipeline par étape (FCFA)</h6><div class="crm-graphique"><canvas id="graphPipeline" aria-label="Montant du pipeline par étape" role="img"></canvas></div></div></div>
        <div class="col-12 mb-30"><div class="bg-style p-3"><h6>Nouveaux clients par mois</h6><div class="crm-graphique"><canvas id="graphEvolution" aria-label="Nouveaux clients par mois" role="img"></canvas></div></div></div>
    </div>
@endsection

@push('post_scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <script>
        (function () {
            'use strict';
            if (!window.Chart) { return; }
            var sources = @json(array_values($stats['sources']));
            var pipeline = @json(array_values($stats['pipeline_par_etape']));
            var evolution = @json($stats['evolution']);
            var couleurs = ['#1c4b9c', '#2f8f2f', '#e0a100', '#6a3fb5', '#c93a3a', '#6b7587'];
            var options = { responsive: true, maintainAspectRatio: false };

            new Chart(document.getElementById('graphSources'), {
                type: 'doughnut',
                data: { labels: sources.map(function (s) { return s.libelle; }), datasets: [{ data: sources.map(function (s) { return s.nombre; }), backgroundColor: couleurs }] },
                options: Object.assign({ plugins: { legend: { position: 'bottom' } } }, options)
            });
            new Chart(document.getElementById('graphPipeline'), {
                type: 'bar',
                data: { labels: pipeline.map(function (p) { return p.libelle; }), datasets: [{ label: 'Montant (FCFA)', data: pipeline.map(function (p) { return p.total; }), backgroundColor: '#1c4b9c' }] },
                options: Object.assign({ plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }, options)
            });
            new Chart(document.getElementById('graphEvolution'), {
                type: 'line',
                data: { labels: Object.keys(evolution), datasets: [{ label: 'Nouveaux clients', data: Object.values(evolution), borderColor: '#2f8f2f', backgroundColor: 'rgba(47,143,47,.15)', fill: true, tension: .3 }] },
                options: Object.assign({ plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }, options)
            });
        }());
    </script>
@endpush
