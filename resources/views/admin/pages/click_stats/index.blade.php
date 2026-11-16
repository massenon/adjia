@extends('admin.master', ['menu' => 'cms', 'submenu' => 'click_stats'])
@section('title', $title)
@php
    $labels = ['whatsapp' => 'WhatsApp', 'call' => 'Appel', 'email' => 'E-mail', 'cta' => 'Boutons d’action', 'product' => 'Produits', 'other' => 'Autres'];
@endphp
@section('content')
    <div class="row">
        <div class="col-md-12">
            <div class="breadcrumb__content">
                <div class="breadcrumb__content__left">
                    <div class="breadcrumb__title"><h2>Statistiques de clics</h2></div>
                </div>
                <div class="breadcrumb__content__right">
                    <nav aria-label="breadcrumb">
                        <ul class="breadcrumb">
                            <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Accueil</a></li>
                            <li class="breadcrumb-item active" aria-current="page">Statistiques de clics</li>
                        </ul>
                    </nav>
                </div>
            </div>
        </div>
    </div>

    <form method="get" class="bg-style p-3 mb-30 d-flex flex-wrap gap-3 align-items-end">
        <div>
            <label for="periode" class="form-label">Période</label>
            <select id="periode" name="periode" class="form-select" onchange="this.form.submit()">
                @foreach ([7 => '7 derniers jours', 30 => '30 derniers jours', 90 => '90 derniers jours', 365 => '12 derniers mois'] as $v => $l)
                    <option value="{{ $v }}" {{ ($days === $v) ? 'selected' : '' }}>{{ $l }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="type" class="form-label">Type de clic</label>
            <select id="type" name="type" class="form-select" onchange="this.form.submit()">
                <option value="">Tous</option>
                @foreach ($types as $t)
                    <option value="{{ $t }}" {{ ($type === $t) ? 'selected' : '' }}>{{ $labels[$t] }}</option>
                @endforeach
            </select>
        </div>
    </form>

    <div class="row">
        <div class="col-6 col-xl-3 mb-30"><div class="bg-style p-3 h-100"><p class="mb-1 text-muted">Clics</p><h3 class="mb-0">{{ number_format($total, 0, ',', ' ') }}</h3></div></div>
        <div class="col-6 col-xl-3 mb-30"><div class="bg-style p-3 h-100"><p class="mb-1 text-muted">Visiteurs uniques (par jour)</p><h3 class="mb-0">{{ number_format($visitors, 0, ',', ' ') }}</h3></div></div>
        <div class="col-6 col-xl-3 mb-30"><div class="bg-style p-3 h-100"><p class="mb-1 text-muted">WhatsApp</p><h3 class="mb-0">{{ number_format($byType['whatsapp'] ?? 0, 0, ',', ' ') }}</h3></div></div>
        <div class="col-6 col-xl-3 mb-30"><div class="bg-style p-3 h-100"><p class="mb-1 text-muted">Appels</p><h3 class="mb-0">{{ number_format($byType['call'] ?? 0, 0, ',', ' ') }}</h3></div></div>
    </div>

    <div class="row">
        <div class="col-xl-8 mb-30">
            <div class="bg-style p-3 h-100">
                <h3 class="h5 mb-3">Clics par jour</h3>
                <div style="position:relative;height:280px"><canvas id="clicksChart" aria-label="Graphique des clics par jour" role="img"></canvas></div>
            </div>
        </div>
        <div class="col-xl-4 mb-30">
            <div class="bg-style p-3 h-100">
                <h3 class="h5 mb-3">Répartition par type</h3>
                <ul class="list-unstyled mb-0">
                    @foreach ($types as $t)
                        @php $n = $byType[$t] ?? 0; $pct = $total ? round($n / max(1, array_sum($byType->all())) * 100) : 0; @endphp
                        <li class="mb-2">
                            <div class="d-flex justify-content-between"><span>{{ $labels[$t] }}</span><strong>{{ $n }}</strong></div>
                            <div class="progress" style="height:6px"><div class="progress-bar" role="progressbar" style="width: {{ $pct }}%" aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100"></div></div>
                        </li>
                    @endforeach
                </ul>
                <h3 class="h6 mt-4 mb-2">Appareils</h3>
                <p class="mb-0">
                    @forelse ($devices as $d => $n)<span class="badge bg-secondary me-1">{{ ucfirst($d ?: 'inconnu') }} : {{ $n }}</span>@empty<span class="text-muted">Aucune donnée</span>@endforelse
                </p>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-xl-6 mb-30">
            <div class="bg-style p-3 h-100">
                <h3 class="h5 mb-3">Boutons les plus cliqués</h3>
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead><tr><th scope="col">Bouton</th><th scope="col">Type</th><th scope="col" class="text-end">Clics</th></tr></thead>
                        <tbody>
                            @forelse ($topLabels as $row)
                                <tr><td>{{ $row->label ?: '(sans libellé)' }}</td><td>{{ $labels[$row->type] ?? $row->type }}</td><td class="text-end">{{ $row->total }}</td></tr>
                            @empty
                                <tr><td colspan="3" class="text-muted">Aucun clic enregistré sur la période.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-xl-6 mb-30">
            <div class="bg-style p-3 h-100">
                <h3 class="h5 mb-3">Pages qui génèrent le plus de clics</h3>
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead><tr><th scope="col">Page</th><th scope="col" class="text-end">Clics</th></tr></thead>
                        <tbody>
                            @forelse ($topPages as $row)
                                <tr><td class="text-break">{{ $row->page }}</td><td class="text-end">{{ $row->total }}</td></tr>
                            @empty
                                <tr><td colspan="2" class="text-muted">Aucune donnée.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12 mb-30">
            <div class="bg-style p-3">
                <h3 class="h5 mb-3">Derniers clics</h3>
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead><tr><th scope="col">Date</th><th scope="col">Type</th><th scope="col">Bouton</th><th scope="col">Page</th><th scope="col">Appareil</th></tr></thead>
                        <tbody>
                            @forelse ($recent as $c)
                                <tr>
                                    <td>{{ $c->created_at->format('d/m/Y H:i') }}</td>
                                    <td>{{ $labels[$c->type] ?? $c->type }}</td>
                                    <td>{{ $c->label }}</td>
                                    <td class="text-break">{{ $c->page }}</td>
                                    <td>{{ $c->device }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-muted">Aucun clic enregistré.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <script>
        (function () {
            var data = @json($series);
            var el = document.getElementById('clicksChart');
            if (!el || !window.Chart) { return; }
            new Chart(el, {
                type: 'bar',
                data: {
                    labels: Object.keys(data).map(function (d) { return d.slice(8) + '/' + d.slice(5, 7); }),
                    datasets: [{ label: 'Clics', data: Object.values(data), backgroundColor: '#986848', borderRadius: 4 }]
                },
                options: { maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
            });
        })();
    </script>
@endsection
