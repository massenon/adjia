@extends('admin.master', ['menu' => 'comptabilite', 'submenu' => 'compta-dashboard'])
@section('title', $title)
@php use App\Support\Facturation\Money; @endphp
@section('content')
    @include('admin.pages.compta._nav', ['titre' => 'Tableau de bord Comptabilité', 'actif' => 'dashboard'])

    <p class="cpt-mention" role="note">Les chiffres ci-dessous sont des états de gestion préliminaires, à valider par un expert-comptable : ils ne remplacent ni les états financiers SYSCOHADA ni les déclarations fiscales.</p>

    @if ($d['exercice'] === null)
        <div class="adm-card">
            <p class="cpt-vide">Aucun exercice n’est encore ouvert. Il se crée automatiquement à la première écriture, ou vous pouvez l’ouvrir vous-même.</p>
            @can('compta-cloturer')
                <p class="text-center mb-0"><a class="tf-btn btn-primary" href="{{ route('admin.compta.exercices.index') }}">Ouvrir un exercice</a></p>
            @endcan
        </div>
    @else
        @php $e = $d['exercice']; @endphp
        <p class="cpt-resume">
            <span>Exercice : <strong>{{ $e->libelle }}</strong> du {{ $e->date_debut->format('d/m/Y') }} au {{ $e->date_fin->format('d/m/Y') }}</span>
            <span class="adm-badge {{ $e->estOuvert() ? 'adm-badge--success' : 'adm-badge--muted' }}">{{ $e->estOuvert() ? 'Ouvert' : 'Clôturé' }}</span>
        </p>

        <section aria-labelledby="kpis-titre">
            <h2 id="kpis-titre" class="adm-sr-only">Indicateurs de comptabilité</h2>
            <div class="adm-kpis">
                <div class="adm-card adm-kpi">
                    <span class="adm-kpi__label">Créances clients</span>
                    <span class="adm-kpi__value">{{ Money::fcfa($d['creances']) }}</span>
                    <a class="adm-kpi__hint" href="{{ route('admin.compta.rapports.show', 'agee-clients') }}">Compte 411 · balance âgée</a>
                </div>
                <div class="adm-card adm-kpi">
                    <span class="adm-kpi__label">Dettes fournisseurs</span>
                    <span class="adm-kpi__value">{{ Money::fcfa($d['dettes']) }}</span>
                    <a class="adm-kpi__hint" href="{{ route('admin.compta.rapports.show', 'agee-fournisseurs') }}">Compte 401 · balance âgée</a>
                </div>
                <div class="adm-card adm-kpi">
                    <span class="adm-kpi__label">{{ $d['tva']['a_payer'] > 0 || $d['tva']['credit_a_reporter'] === 0 ? 'TVA à payer' : 'Crédit de TVA' }}</span>
                    <span class="adm-kpi__value">{{ Money::fcfa($d['tva']['a_payer'] > 0 || $d['tva']['credit_a_reporter'] === 0 ? $d['tva']['a_payer'] : $d['tva']['credit_a_reporter']) }}</span>
                    <a class="adm-kpi__hint" href="{{ route('admin.compta.rapports.show', 'tva') }}">Collectée {{ Money::fcfa($d['tva']['collectee']) }} − déductible {{ Money::fcfa($d['tva']['deductible']) }}</a>
                </div>
                <div class="adm-card adm-kpi">
                    <span class="adm-kpi__label">Résultat de l’exercice</span>
                    <span class="adm-kpi__value {{ $d['resultat'] < 0 ? 'cpt-negatif' : '' }}">{{ Money::fcfa($d['resultat']) }}</span>
                    <a class="adm-kpi__hint" href="{{ route('admin.compta.rapports.show', 'resultat') }}">{{ $d['resultat'] >= 0 ? 'Bénéfice' : 'Perte' }} à ce jour (produits − charges)</a>
                </div>
                <div class="adm-card adm-kpi {{ $d['brouillons']['nombre'] ? 'adm-kpi--alert' : '' }}">
                    <span class="adm-kpi__label">Brouillons à traiter</span>
                    <span class="adm-kpi__value">{{ $d['brouillons']['nombre'] }}</span>
                    <a class="adm-kpi__hint" href="{{ route('admin.compta.ecritures.index', ['statut' => 'brouillon']) }}">Écritures non validées</a>
                </div>
            </div>
        </section>

        <div class="adm-grid">
            <section class="adm-card adm-col-8" aria-labelledby="g-mois">
                <h2 class="adm-card__title" id="g-mois">Produits et charges par mois</h2>
                <div class="cpt-chart"><canvas id="chart-mois" role="img" aria-label="Produits et charges par mois, en FCFA. Le détail figure dans le tableau ci-dessous."></canvas></div>
                <details class="mt-3">
                    <summary>Afficher les valeurs sous forme de tableau</summary>
                    <div class="table-responsive">
                        <table class="table cpt-table">
                            <caption class="adm-sr-only">Produits et charges par mois</caption>
                            <thead><tr><th scope="col">Mois</th><th scope="col" class="cpt-num">Produits</th><th scope="col" class="cpt-num">Charges</th></tr></thead>
                            <tbody>@foreach ($d['mois'] as $m)<tr><td>{{ $m['label'] }}</td><td class="cpt-num">{{ Money::fcfa($m['produits']) }}</td><td class="cpt-num">{{ Money::fcfa($m['charges']) }}</td></tr>@endforeach</tbody>
                        </table>
                    </div>
                </details>
            </section>
            <section class="adm-card adm-col-4" aria-labelledby="g-treso">
                <h2 class="adm-card__title" id="g-treso">Trésorerie par compte</h2>
                @if ($d['tresorerie'])
                    <ul class="adm-list">
                        @foreach ($d['tresorerie'] as $c)
                            <li><span><span class="cpt-code">{{ $c['code'] }}</span> {{ $c['libelle'] }}</span><strong class="{{ $c['solde'] < 0 ? 'cpt-negatif' : '' }}">{{ Money::fcfa($c['solde']) }}</strong></li>
                        @endforeach
                        <li><span><strong>Total</strong></span><strong>{{ Money::fcfa(array_sum(array_column($d['tresorerie'], 'solde'))) }}</strong></li>
                    </ul>
                @else
                    <p class="cpt-vide">Aucun mouvement de trésorerie comptabilisé pour le moment.</p>
                @endif
            </section>
        </div>
    @endif

    <section class="adm-card" aria-labelledby="g-brouillons">
        <h2 class="adm-card__title" id="g-brouillons">Écritures en brouillon à traiter</h2>
        @if ($d['brouillons']['nombre'])
            <div class="table-responsive">
                <table class="table cpt-table align-middle">
                    <caption class="adm-sr-only">Dernières écritures en brouillon</caption>
                    <thead><tr><th scope="col">Date</th><th scope="col">Journal</th><th scope="col">Libellé</th><th scope="col">Ce qu’il faut faire</th><th scope="col"><span class="adm-sr-only">Action</span></th></tr></thead>
                    <tbody>
                        @foreach ($d['brouillons']['recents'] as $b)
                            <tr>
                                <td>{{ $b->date_ecriture->format('d/m/Y') }}</td><td>{{ $b->journal->code }}</td><td>{{ $b->libelle }}</td>
                                <td>{{ $b->message ?? 'À valider.' }}</td>
                                <td class="text-end"><a class="tf-btn btn-stroke btn-sm" href="{{ route('admin.compta.ecritures.show', $b) }}">Ouvrir<span class="adm-sr-only"> {{ $b->libelle }}</span></a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="mb-0"><a href="{{ route('admin.compta.ecritures.index', ['statut' => 'brouillon']) }}">Voir les {{ $d['brouillons']['nombre'] }} brouillon(s)</a></p>
        @else
            <p class="cpt-vide">Aucun brouillon : toutes les écritures sont validées.</p>
        @endif
    </section>

    @isset($d['mois'])<script type="application/json" id="cpt-data">@json(['mois' => $d['mois']])</script>@endisset
@endsection

@push('post_scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <script src="{{ asset('backend/js/compta/dashboard.js') }}"></script>
@endpush
