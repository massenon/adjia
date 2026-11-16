@extends('admin.master', ['menu' => 'marketing', 'submenu' => 'chat'])
@section('title', $title)
@php
    $pct = fn ($v) => $v === null ? '—' : $v . ' %';
@endphp
@section('content')
    @include('admin.pages.chat._nav', ['titre' => 'Statistiques', 'actif' => 'stats'])

    <form method="get" class="bg-style p-3 mb-30 d-flex flex-wrap gap-3 align-items-end">
        <div>
            <label for="jours" class="form-label">Période</label>
            <select id="jours" name="jours" class="form-select" onchange="this.form.submit()">
                @foreach ([7 => '7 derniers jours', 30 => '30 derniers jours', 90 => '90 derniers jours'] as $v => $l)
                    <option value="{{ $v }}" {{ ($jours === $v) ? 'selected' : '' }}>{{ $l }}</option>
                @endforeach
            </select>
        </div>
    </form>

    <div class="adm-kpis">
        <div class="adm-card adm-kpi"><span class="adm-kpi__label">Conversations</span><span class="adm-kpi__value">{{ $total }}</span><span class="adm-kpi__hint">{{ $questions }} question(s) posée(s)</span></div>
        <div class="adm-card adm-kpi"><span class="adm-kpi__label">Taux de résolution</span><span class="adm-kpi__value">{{ $pct($tauxResolution) }}</span><span class="adm-kpi__hint">conversations passées en « résolue »</span></div>
        <div class="adm-card adm-kpi"><span class="adm-kpi__label">Taux de transfert</span><span class="adm-kpi__value">{{ $pct($tauxTransfert) }}</span><span class="adm-kpi__hint">vers WhatsApp ou rappel</span></div>
        <div class="adm-card adm-kpi"><span class="adm-kpi__label">Questions avec réponse</span><span class="adm-kpi__value">{{ $pct($tauxReponse) }}</span><span class="adm-kpi__hint">au-dessus du seuil de confiance</span></div>
        <div class="adm-card adm-kpi"><span class="adm-kpi__label">Votes</span><span class="adm-kpi__value">{{ $votesUtiles }} / {{ $votesInutiles }}</span><span class="adm-kpi__hint">utile / pas utile</span></div>
    </div>

    <div class="row">
        <div class="col-12 mb-30"><div class="bg-style p-3"><h2 class="h6">Messages des visiteurs par jour</h2><div class="chat-graphique"><canvas id="graphJours" role="img" aria-label="Nombre de messages des visiteurs par jour"></canvas></div></div></div>
        <div class="col-lg-7 mb-30">
            <div class="bg-style p-3 h-100">
                <h2 class="h6">Questions fréquentes</h2>
                @if ($frequentes === [])
                    <p class="text-muted mb-0">Aucune question sur la période.</p>
                @else
                    <ol class="mb-0">
                        @foreach ($frequentes as $f)<li class="mb-1">{{ $f['exemple'] }} <span class="adm-badge adm-badge--primary">{{ $f['n'] }}</span></li>@endforeach
                    </ol>
                @endif
            </div>
        </div>
        <div class="col-lg-5 mb-30">
            <div class="bg-style p-3 h-100">
                <h2 class="h6">Mode IA</h2>
                @if ($ia['appels'] === 0)
                    <p class="text-muted mb-0">{{ $iaActive ? 'Mode IA actif, aucun appel sur la période.' : 'Le mode IA n’est pas actif : aucun coût.' }}</p>
                @else
                    <p class="mb-1">{{ $ia['appels'] }} réponse(s) générée(s) sur la période.</p>
                    <p class="mb-1">{{ number_format($ia['entree'], 0, ',', ' ') }} jetons envoyés, {{ number_format($ia['sortie'], 0, ',', ' ') }} jetons reçus.</p>
                    <p class="mb-0"><strong>Coût estimé : {{ number_format($ia['cout'], 4, ',', ' ') }} $</strong> <small class="text-muted">(tarif indicatif du modèle rapide ; la facture Anthropic fait foi)</small></p>
                @endif
            </div>
        </div>
    </div>
@endsection

@push('post_scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <script type="application/json" id="chat-serie">@json($serie)</script>
    <script>
        (function () {
            'use strict';
            var node = document.getElementById('chat-serie'), canvas = document.getElementById('graphJours');
            if (!window.Chart || !node || !canvas) { return; }
            var data = JSON.parse(node.textContent);
            Chart.defaults.font.family = '"DM Sans", system-ui, sans-serif';
            new Chart(canvas.getContext('2d'), {
                type: 'bar',
                data: { labels: data.map(function (d) { return d.jour; }), datasets: [{ label: 'Messages', data: data.map(function (d) { return d.n; }), backgroundColor: '#2F3BA2', borderRadius: 4 }] },
                options: { maintainAspectRatio: false, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }, plugins: { legend: { display: false } } }
            });
        })();
    </script>
@endpush
