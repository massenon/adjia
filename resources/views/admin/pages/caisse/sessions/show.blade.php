@extends('admin.master')
@section('title', $title)
@php
    use App\Support\Facturation\Money;
    use App\Models\Facturation\Paiement;
    use App\Models\Caisse\Vente;
    $cloturee = ! $session->estOuverte();
@endphp
@section('content')
    @include('admin.pages.caisse._nav', ['titre' => $title, 'actif' => 'sessions'])

    @unless ($cloturee)
        <div class="adm-alert adm-alert--info mb-30" role="status"><i class="fas fa-circle-info" aria-hidden="true"></i><span>Session en cours : les chiffres ci-dessous sont provisoires. Le rapport Z est figé à la clôture.</span></div>
    @endunless

    <div class="fact-fiche">
        <div>
            <section class="adm-card mb-30" aria-labelledby="z-synthese">
                <h2 class="adm-card__title" id="z-synthese">Synthèse</h2>
                <dl class="fact-kv">
                    <dt>Ventes</dt><dd>{{ $rapport['ventes'] }} (panier moyen {{ Money::fcfa($rapport['panier_moyen']) }})</dd>
                    <dt>Total TTC</dt><dd><strong>{{ Money::fcfa($rapport['total_ttc']) }}</strong></dd>
                    <dt>Total HT / TVA</dt><dd>{{ Money::fcfa($rapport['total_ht']) }} / {{ Money::fcfa($rapport['total_tva']) }}</dd>
                    <dt>Remises accordées</dt><dd>{{ Money::fcfa($rapport['remises']) }}</dd>
                    <dt>Retours</dt><dd>{{ $rapport['retours_nombre'] }} ({{ Money::fcfa($rapport['retours_montant']) }})</dd>
                    <dt>Ventes hors ligne</dt><dd>{{ $rapport['ventes_hors_ligne'] }}</dd>
                    <dt>Ventes avec avertissement</dt><dd>{{ $rapport['ventes_avec_avertissement'] }}</dd>
                </dl>
            </section>

            <section class="adm-card mb-30" aria-labelledby="z-modes">
                <h2 class="adm-card__title" id="z-modes">Encaissements par mode</h2>
                <ul class="adm-list">
                    @forelse ($rapport['par_mode'] as $mode => $montant)<li><span>{{ Paiement::MODES[$mode] ?? $mode }}</span><strong>{{ Money::fcfa($montant) }}</strong></li>@empty<li><span>Aucun encaissement.</span></li>@endforelse
                </ul>
            </section>

            <section class="adm-card mb-30" aria-labelledby="z-ventes">
                <h2 class="adm-card__title" id="z-ventes">Ventes de la session</h2>
                <div class="table-responsive"><table class="table fact-table"><caption class="adm-sr-only">Ventes de la session</caption>
                    <thead><tr><th scope="col">Ticket</th><th scope="col">Heure</th><th scope="col">Statut</th><th scope="col" class="fact-num">Total TTC</th></tr></thead>
                    <tbody>
                    @forelse ($ventes as $v)@php $etat = $v->etat(); @endphp<tr><td><a href="{{ route('admin.caisse.ventes.show', $v) }}">{{ $v->reference() }}</a></td><td>{{ $v->vendu_le->format('H:i') }}</td><td>{{ Vente::ETATS[$etat] }}</td><td class="fact-num">{{ Money::fcfa($v->total_ttc) }}</td></tr>
                    @empty<tr><td colspan="4" class="fact-vide">Aucune vente.</td></tr>@endforelse
                    </tbody></table></div>
            </section>

            <section class="adm-card" aria-labelledby="z-mvt">
                <h2 class="adm-card__title" id="z-mvt">Mouvements de caisse</h2>
                <div class="table-responsive"><table class="table fact-table"><caption class="adm-sr-only">Mouvements de caisse de la session</caption>
                    <thead><tr><th scope="col">Heure</th><th scope="col">Type</th><th scope="col">Motif</th><th scope="col">Justificatif</th><th scope="col">Par</th><th scope="col" class="fact-num">Montant</th></tr></thead>
                    <tbody>@forelse ($session->mouvements as $m)<tr><td>{{ $m->created_at->format('H:i') }}</td><td>{{ $m->libelleType() }}</td><td>{{ $m->motif }}</td><td>{{ $m->justificatif }}</td><td>{{ $m->auteur?->name }}</td><td class="fact-num">{{ \App\Models\Caisse\Mouvement::TYPES[$m->type][1] > 0 ? '+' : '-' }}{{ Money::fcfa($m->montant) }}</td></tr>@empty<tr><td colspan="6" class="fact-vide">Aucun mouvement.</td></tr>@endforelse</tbody></table></div>
            </section>
        </div>

        <aside>
            <section class="adm-card mb-30" aria-labelledby="z-caisse">
                <h2 class="adm-card__title" id="z-caisse">Espèces dans le tiroir</h2>
                <dl class="fact-kv">
                    <dt>Point de vente</dt><dd>{{ $session->pointVente?->nom }}</dd>
                    <dt>Caissier</dt><dd>{{ $session->caissier?->name }}</dd>
                    <dt>Ouverture</dt><dd>{{ $session->ouverte_le->format('d/m/Y H:i') }}</dd>
                    @if ($cloturee)<dt>Clôture</dt><dd>{{ $session->cloturee_le->format('d/m/Y H:i') }}</dd>@endif
                    <dt>Fond de caisse</dt><dd>{{ Money::fcfa($rapport['fond_caisse']) }}</dd>
                    <dt>+ Espèces encaissées</dt><dd>{{ Money::fcfa($rapport['especes_encaissees']) }}</dd>
                    <dt>+ Dépôts</dt><dd>{{ Money::fcfa($rapport['depots']) }}</dd>
                    <dt>− Retraits</dt><dd>{{ Money::fcfa($rapport['retraits']) }}</dd>
                    <dt>− Dépenses</dt><dd>{{ Money::fcfa($rapport['depenses']) }}</dd>
                    <dt>− Retours remboursés en espèces</dt><dd>{{ Money::fcfa($rapport['retours_especes']) }}</dd>
                    <dt>Espèces attendues</dt><dd><strong>{{ Money::fcfa($rapport['especes_theoriques']) }}</strong></dd>
                    @if ($cloturee)
                        <dt>Espèces comptées</dt><dd><strong>{{ Money::fcfa($session->especes_comptees) }}</strong></dd>
                        <dt>Écart</dt><dd class="{{ $session->ecart < 0 ? 'fact-retard' : '' }}"><strong>{{ Money::fcfa($session->ecart) }}</strong> {{ $session->ecart === 0 ? '(caisse juste)' : ($session->ecart > 0 ? '(excédent)' : '(manque)') }}</dd>
                        @if ($session->note_cloture)<dt>Note</dt><dd>{{ $session->note_cloture }}</dd>@endif
                    @endif
                </dl>
            </section>
            @if ($cloturee)
                <section class="adm-card" aria-labelledby="z-export">
                    <h2 class="adm-card__title" id="z-export">Rapport Z {{ $session->numero_z }}</h2>
                    <p class="text-muted">Figé à la clôture : ni les ventes ni les montants de cette session ne peuvent plus changer.</p>
                    <div class="fact-actions">
                        <a class="tf-btn btn-primary btn-sm" href="{{ route('admin.caisse.sessions.pdf', $session) }}" target="_blank" rel="noopener"><i class="fas fa-file-pdf" aria-hidden="true"></i> PDF</a>
                        <a class="tf-btn btn-stroke btn-sm" href="{{ route('admin.caisse.sessions.csv', $session) }}"><i class="fas fa-file-csv" aria-hidden="true"></i> CSV des ventes</a>
                    </div>
                </section>
            @endif
        </aside>
    </div>
@endsection
