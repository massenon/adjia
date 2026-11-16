@extends('admin.master', ['menu' => 'crm', 'submenu' => 'crm_opportunites'])
@section('title', $title)
@php
    use App\Models\Crm\Opportunite;
    use App\Support\Crm\Format;
    $peutModifier = auth()->user()->can('crm-opportunite-edit');
    $donneesOpp = fn (Opportunite $o) => [
        'id' => $o->id, 'client_id' => $o->client_id, 'client_nom' => $o->client->nom, 'titre' => $o->titre, 'montant' => $o->montant,
        'etape' => $o->etape, 'probabilite' => $o->probabilite, 'date_cloture_prevue' => $o->date_cloture_prevue?->format('Y-m-d'), 'order_id' => $o->order_id,
    ];
@endphp
@section('content')
    @include('admin.pages.crm._nav', ['titre' => 'Opportunités', 'actif' => 'opportunites'])

    <div class="bg-style p-3 mb-30">
        <details class="mb-3 p-3 border rounded">
            <summary class="fw-semibold"><i class="fas fa-info-circle"></i> Comment ça marche ?</summary>
            <div class="mt-2 small">
                <p class="mb-2">Une <strong>opportunité</strong> est une vente ou un devis en cours avec un client, de la demande à la décision.</p>
                <p class="mb-2"><strong>Étapes :</strong> Nouveau (demande reçue) → Devis envoyé → Négociation → Gagné ou Perdu. Glissez la carte ou utilisez la liste déroulante pour changer d’étape.</p>
                <p class="mb-2"><strong>À remplir :</strong> un titre précis (objet et quantité), le montant proposé en FCFA (laissez 0 tant que le devis n’est pas chiffré) et la date de clôture prévue (date de réponse attendue du client).</p>
                <p class="mb-2"><strong>Relances :</strong> chaque opportunité peut avoir un rappel WhatsApp, appel ou e-mail (menu Relances). Cliquez « Fait » après le contact pour l’inscrire à l’historique.</p>
                <p class="mb-0"><strong>Tableau de bord :</strong> le pipeline en FCFA additionne les opportunités encore ouvertes ; le taux de conversion = gagnées ÷ (gagnées + perdues) sur la période.</p>
            </div>
        </details>
        <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
            <div class="btn-group" role="group" aria-label="Type de vue">
                <a class="btn btn-outline-primary {{ $vue === 'kanban' ? 'active' : '' }}" href="{{ route('admin.crm.opportunites.index') }}"><i class="fas fa-columns"></i> Pipeline</a>
                <a class="btn btn-outline-primary {{ $vue === 'liste' ? 'active' : '' }}" href="{{ route('admin.crm.opportunites.index', ['vue' => 'liste']) }}"><i class="fas fa-list"></i> Liste</a>
            </div>
            @can('crm-opportunite-create')
                <button type="button" class="btn btn-primary" data-opp-ouvrir=""><i class="fas fa-plus"></i> Nouvelle opportunité</button>
            @endcan
        </div>

        @if ($vue === 'kanban')
            <div class="crm-kanban" id="kanban">
                @foreach (Opportunite::ETAPES as $etape => $libelle)
                    <section class="crm-colonne" data-etape="{{ $etape }}" aria-label="{{ $libelle }}">
                        <h6>{{ $libelle }} <span class="badge bg-secondary" data-nombre>{{ $totaux[$etape]['nombre'] }}</span></h6>
                        <div class="crm-total" data-total>{{ Format::fcfa($totaux[$etape]['total']) }}</div>
                        <div data-cartes>
                            @foreach ($colonnes[$etape] as $o)
                                @include('admin.pages.crm.opportunites._carte', ['o' => $o, 'donnees' => $donneesOpp($o)])
                            @endforeach
                        </div>
                        @if ($totaux[$etape]['nombre'] > $colonnes[$etape]->count())
                            <div class="small text-muted">Les {{ $colonnes[$etape]->count() }} plus récentes sont affichées. <a href="{{ route('admin.crm.opportunites.index', ['vue' => 'liste', 'etape' => $etape]) }}">Tout voir</a></div>
                        @endif
                    </section>
                @endforeach
            </div>
        @else
            <form method="get" class="row g-2 mb-3">
                <input type="hidden" name="vue" value="liste">
                <div class="col-8 col-md-4">
                    <select name="etape" class="form-select" aria-label="Étape" onchange="this.form.submit()">
                        <option value="">Toutes les étapes</option>
                        @foreach (Opportunite::ETAPES as $cle => $libelle)<option value="{{ $cle }}" {{ $etape === $cle ? 'selected' : '' }}>{{ $libelle }} ({{ $totaux[$cle]['nombre'] }})</option>@endforeach
                    </select>
                </div>
            </form>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead><tr><th>Opportunité</th><th>Client</th><th class="text-end">Montant</th><th>Étape</th><th class="d-none d-md-table-cell">Probabilité</th><th class="d-none d-md-table-cell">Clôture prévue</th><th>Actions</th></tr></thead>
                    <tbody>
                        @forelse ($opportunites as $o)
                            <tr>
                                <td class="fw-semibold">{{ $o->titre }}</td>
                                <td>{{ $o->client->nom }}</td>
                                <td class="text-end">{{ Format::fcfa($o->montant) }}</td>
                                <td><span class="crm-badge {{ $o->etape }}">{{ Opportunite::ETAPES[$o->etape] }}</span></td>
                                <td class="d-none d-md-table-cell">{{ $o->probabilite }} %</td>
                                <td class="d-none d-md-table-cell">{{ $o->date_cloture_prevue?->format('d/m/Y') ?? '—' }}</td>
                                <td>
                                    <div class="crm-actions">
                                        @can('crm-opportunite-edit')
                                            <button type="button" class="btn btn-sm btn-outline-primary" data-opp-ouvrir="{{ json_encode($donneesOpp($o)) }}" aria-label="Modifier {{ $o->titre }}"><i class="fas fa-pen"></i></button>
                                        @endcan
                                        @can('crm-opportunite-delete')
                                            <button type="button" class="btn btn-sm btn-outline-danger" aria-label="Supprimer {{ $o->titre }}" data-crm-url="{{ route('admin.crm.opportunites.destroy', $o) }}" data-methode="DELETE" data-confirmation="Supprimer l’opportunité « {{ $o->titre }} » ?"><i class="fas fa-trash-alt"></i></button>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted py-4">Aucune opportunité.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $opportunites->links('pagination::bootstrap-4') }}
        @endif
    </div>

    <div class="modal fade" id="oppModal" tabindex="-1" aria-labelledby="oppModalTitre" aria-hidden="true"
        data-url-store="{{ route('admin.crm.opportunites.store') }}" data-url-update="{{ route('admin.crm.opportunites.update', '__ID__') }}">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="oppModalTitre">Opportunité</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                </div>
                <div class="modal-body">
                    <form id="opp-form" method="post" action="" data-crm-form data-apres="recharger" novalidate>
                        @csrf
                        <input type="hidden" name="_method" value="PUT" disabled>
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label" for="o-client">Client *</label>
                                <select class="form-select" id="o-client" name="client_id" data-url="{{ route('admin.crm.clients.recherche') }}"></select>
                            </div>
                            <div class="col-12"><label class="form-label" for="o-titre">Titre *</label><input class="form-control" id="o-titre" name="titre" maxlength="190"></div>
                            <div class="col-md-6"><label class="form-label" for="o-montant">Montant (FCFA) *</label><input class="form-control" id="o-montant" type="number" min="0" step="1" name="montant" value="0"></div>
                            <div class="col-md-6">
                                <label class="form-label" for="o-etape">Étape *</label>
                                <select class="form-select" id="o-etape" name="etape">
                                    @foreach (Opportunite::ETAPES as $cle => $libelle)<option value="{{ $cle }}">{{ $libelle }}</option>@endforeach
                                </select>
                            </div>
                            <div class="col-md-4"><label class="form-label" for="o-probabilite">Probabilité (%)</label><input class="form-control" id="o-probabilite" type="number" min="0" max="100" name="probabilite"></div>
                            <div class="col-md-4"><label class="form-label" for="o-date">Clôture prévue</label><input class="form-control" id="o-date" type="date" name="date_cloture_prevue"></div>
                            <div class="col-md-4"><label class="form-label" for="o-commande">N° interne de commande</label><input class="form-control" id="o-commande" type="number" min="1" name="order_id" placeholder="Optionnel"></div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-primary" form="opp-form">Enregistrer</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('post_scripts')
    <script src="{{ asset('backend/js/crm/crm.js') }}"></script>
    <script>
        (function () {
            'use strict';
            var urlEtape = @json(route('admin.crm.opportunites.etape', '__ID__'));
            var peutModifier = @json($peutModifier);
            var probabilites = @json(Opportunite::PROBABILITES);
            var modaleEl = document.getElementById('oppModal');
            var form = document.getElementById('opp-form');
            var methode = form.querySelector('[name=_method]');
            var select = document.getElementById('o-client');
            var modale = null;

            CRM.initSelectClient(select, modaleEl);

            function ouvrir(d) {
                CRM.effacerErreurs(form);
                form.reset();
                jQuery(select).empty().trigger('change');
                methode.disabled = !d;
                form.action = d ? modaleEl.getAttribute('data-url-update').replace('__ID__', d.id) : modaleEl.getAttribute('data-url-store');
                if (d) {
                    select.add(new Option(d.client_nom, d.client_id, true, true));
                    ['titre', 'montant', 'etape', 'probabilite', 'date_cloture_prevue', 'order_id'].forEach(function (n) { form.elements[n].value = d[n] == null ? '' : d[n]; });
                } else {
                    form.elements.probabilite.value = probabilites.nouveau;
                }
                modale = modale || new bootstrap.Modal(modaleEl);
                modale.show();
            }

            // Probabilité par défaut selon l'étape choisie
            form.elements.etape.addEventListener('change', function () { form.elements.probabilite.value = probabilites[this.value]; });

            document.addEventListener('click', function (e) {
                var b = e.target.closest('[data-opp-ouvrir]');
                if (!b) { return; }
                var v = b.getAttribute('data-opp-ouvrir');
                var d = v ? JSON.parse(v) : null;
                var carte = b.closest('.crm-carte');
                if (d && carte) { // la carte a pu changer d'étape depuis le chargement de la page
                    d.etape = carte.querySelector('select').value;
                    d.probabilite = carte.querySelector('[data-proba]').textContent;
                }
                ouvrir(d);
            });

            // Changement d'étape (liste déroulante ou glisser-déposer)
            function deplacer(carte, etape) {
                var origine = carte.closest('.crm-colonne');
                CRM.requete(urlEtape.replace('__ID__', carte.getAttribute('data-id')), {
                    method: 'POST',
                    body: (function () { var f = new FormData(); f.append('_method', 'PATCH'); f.append('etape', etape); return f; }())
                }).then(function (res) {
                    if (!res.ok) { CRM.toast('Impossible de changer l’étape.', 'error'); carte.querySelector('select').value = origine.getAttribute('data-etape'); return; }
                    document.querySelector('.crm-colonne[data-etape="' + etape + '"] [data-cartes]').prepend(carte);
                    carte.querySelector('select').value = etape;
                    carte.querySelector('[data-proba]').textContent = res.donnees.probabilite;
                    Object.keys(res.donnees.totaux).forEach(function (cle) {
                        var col = document.querySelector('.crm-colonne[data-etape="' + cle + '"]');
                        col.querySelector('[data-nombre]').textContent = res.donnees.totaux[cle].nombre;
                        col.querySelector('[data-total]').textContent = new Intl.NumberFormat('fr-FR').format(res.donnees.totaux[cle].total).replace(/[  ]/g, ' ') + ' FCFA';
                    });
                    CRM.toast(res.donnees.message);
                });
            }

            document.addEventListener('change', function (e) {
                if (e.target.matches('.crm-carte select')) { deplacer(e.target.closest('.crm-carte'), e.target.value); }
            });

            if (peutModifier) {
                var enCours = null;
                document.addEventListener('dragstart', function (e) {
                    var carte = e.target.closest && e.target.closest('.crm-carte');
                    if (carte) { enCours = carte; e.dataTransfer.effectAllowed = 'move'; e.dataTransfer.setData('text/plain', carte.getAttribute('data-id')); }
                });
                document.querySelectorAll('.crm-colonne').forEach(function (col) {
                    col.addEventListener('dragover', function (e) { if (enCours) { e.preventDefault(); col.classList.add('survol'); } });
                    col.addEventListener('dragleave', function () { col.classList.remove('survol'); });
                    col.addEventListener('drop', function (e) {
                        e.preventDefault();
                        col.classList.remove('survol');
                        if (enCours && enCours.closest('.crm-colonne') !== col) { deplacer(enCours, col.getAttribute('data-etape')); }
                        enCours = null;
                    });
                });
            }
        }());
    </script>
@endpush
