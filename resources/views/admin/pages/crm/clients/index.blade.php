@extends('admin.master', ['menu' => 'crm', 'submenu' => 'crm_clients'])
@section('title', $title)
@php
    use App\Models\Crm\Client;
    $requete = request()->query();
    $lien = fn (array $params) => route('admin.crm.clients.index', array_filter(array_merge($requete, $params, ['page' => null]), fn ($v) => $v !== null && $v !== ''));
    $tri = in_array($filtres['tri'] ?? '', Client::TRIS, true) ? $filtres['tri'] : 'created_at';
    $sens = ($filtres['sens'] ?? 'desc') === 'asc' ? 'asc' : 'desc';
    $lienTri = fn (string $col) => $lien(['tri' => $col, 'sens' => $tri === $col && $sens === 'asc' ? 'desc' : 'asc']);
    $fleche = fn (string $col) => $tri === $col ? ($sens === 'asc' ? ' ▲' : ' ▼') : '';
    $statutActif = $filtres['statut'] ?? '';
    $peutModifier = auth()->user()->can('crm-client-edit');
@endphp
@section('content')
    @include('admin.pages.crm._nav', ['titre' => 'Clients', 'actif' => 'clients'])

    <div class="bg-style p-3 mb-30">
        <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
            <ul class="nav nav-pills gap-1" aria-label="Filtrer par statut">
                <li class="nav-item"><a class="nav-link {{ $statutActif === '' ? 'active' : '' }}" href="{{ $lien(['statut' => null]) }}">Tous <span class="badge bg-secondary">{{ $total }}</span></a></li>
                @foreach (Client::STATUTS as $cle => $libelle)
                    <li class="nav-item"><a class="nav-link {{ $statutActif === $cle ? 'active' : '' }}" href="{{ $lien(['statut' => $cle]) }}">{{ $libelle }} <span class="badge bg-secondary">{{ $compteurs[$cle] ?? 0 }}</span></a></li>
                @endforeach
            </ul>
            <div class="d-flex flex-wrap gap-2">
                @can('crm-client-import')
                    <button type="button" class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#importModal"><i class="fas fa-file-import"></i> Importer</button>
                @endcan
                @can('crm-client-export')
                    <a class="btn btn-outline-secondary" href="{{ route('admin.crm.clients.export', array_filter($requete, fn ($v, $k) => $k !== 'page' && is_string($v), ARRAY_FILTER_USE_BOTH)) }}"><i class="fas fa-file-export"></i> Exporter CSV</a>
                @endcan
                @can('crm-client-create')
                    <button type="button" class="btn btn-primary" id="btn-nouveau-client"><i class="fas fa-plus"></i> Nouveau client</button>
                @endcan
            </div>
        </div>

        <form method="get" action="{{ route('admin.crm.clients.index') }}" class="row g-2 mb-3">
            @if ($statutActif !== '')<input type="hidden" name="statut" value="{{ $statutActif }}">@endif
            <div class="col-12 col-md-6 col-lg-5">
                <input type="search" class="form-control" name="q" value="{{ $filtres['q'] ?? '' }}" placeholder="Rechercher : nom, entreprise, téléphone, e-mail, ville" aria-label="Recherche">
            </div>
            <div class="col-6 col-md-3 col-lg-3">
                <select name="source" class="form-select" aria-label="Source" onchange="this.form.submit()">
                    <option value="">Toutes les sources</option>
                    @foreach (Client::SOURCES as $cle => $libelle)
                        <option value="{{ $cle }}" {{ ($filtres['source'] ?? '') === $cle ? 'selected' : '' }}>{{ $libelle }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-3 col-lg-2"><button class="btn btn-secondary w-100" type="submit">Rechercher</button></div>
        </form>

        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th class="crm-tri"><a href="{{ $lienTri('nom') }}">Client{{ $fleche('nom') }}</a></th>
                        <th class="d-none d-md-table-cell">Contact</th>
                        <th class="crm-tri d-none d-lg-table-cell"><a href="{{ $lienTri('ville') }}">Ville{{ $fleche('ville') }}</a></th>
                        <th class="crm-tri d-none d-lg-table-cell"><a href="{{ $lienTri('source') }}">Source{{ $fleche('source') }}</a></th>
                        <th class="crm-tri"><a href="{{ $lienTri('statut') }}">Statut{{ $fleche('statut') }}</a></th>
                        <th class="crm-tri d-none d-xl-table-cell"><a href="{{ $lienTri('derniere_interaction_at') }}">Dernière interaction{{ $fleche('derniere_interaction_at') }}</a></th>
                        <th class="crm-tri text-end d-none d-md-table-cell"><a href="{{ $lienTri('valeur_totale') }}">Valeur{{ $fleche('valeur_totale') }}</a></th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($clients as $client)
                        <tr>
                            <td>
                                <a href="#" class="fw-semibold text-decoration-none" data-ouvrir-client="{{ $client->id }}">{{ $client->nom }}</a>
                                @if ($client->entreprise)<div class="small text-muted">{{ $client->entreprise }}</div>@endif
                            </td>
                            <td class="d-none d-md-table-cell small">
                                {{ $client->telephone ?: $client->whatsapp }}
                                @if ($client->email)<div class="text-muted">{{ $client->email }}</div>@endif
                            </td>
                            <td class="d-none d-lg-table-cell">{{ $client->ville }}</td>
                            <td class="d-none d-lg-table-cell">{{ Client::SOURCES[$client->source] ?? $client->source }}</td>
                            <td><span class="crm-badge {{ $client->statut }}">{{ Client::STATUTS[$client->statut] ?? $client->statut }}</span></td>
                            <td class="d-none d-xl-table-cell small">{{ $client->derniere_interaction_at?->format('d/m/Y H:i') ?? '—' }}</td>
                            <td class="text-end d-none d-md-table-cell">{{ \App\Support\Crm\Format::fcfa($client->valeur_totale) }}</td>
                            <td>
                                <div class="crm-actions">
                                    @if ($client->lienTelephone())
                                        <a class="btn btn-sm btn-outline-secondary" href="{{ $client->lienTelephone() }}" title="Appeler" aria-label="Appeler {{ $client->nom }}"><i class="fas fa-phone"></i></a>
                                    @endif
                                    @if ($client->lienWhatsapp())
                                        <a class="btn btn-sm btn-outline-success" href="{{ $client->lienWhatsapp() }}" target="_blank" rel="noopener noreferrer" title="WhatsApp (message modèle)" aria-label="WhatsApp {{ $client->nom }}"><i class="fab fa-whatsapp"></i></a>
                                    @endif
                                    @if ($client->email)
                                        <a class="btn btn-sm btn-outline-secondary" href="mailto:{{ $client->email }}" title="Envoyer un e-mail" aria-label="E-mail à {{ $client->nom }}"><i class="fas fa-envelope"></i></a>
                                    @endif
                                    <button type="button" class="btn btn-sm btn-outline-primary" data-ouvrir-client="{{ $client->id }}" title="{{ $peutModifier ? 'Voir / modifier' : 'Consulter' }}" aria-label="Ouvrir la fiche de {{ $client->nom }}"><i class="fas fa-eye"></i></button>
                                    @can('crm-client-delete')
                                        <button type="button" class="btn btn-sm btn-outline-danger" title="Supprimer" aria-label="Supprimer {{ $client->nom }}"
                                            data-crm-url="{{ route('admin.crm.clients.destroy', $client) }}" data-methode="DELETE"
                                            data-confirmation="Supprimer le client « {{ $client->nom }} » ? Il pourra être restauré par un administrateur technique."><i class="fas fa-trash-alt"></i></button>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">Aucun client ne correspond à votre recherche.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
            <small class="text-muted">{{ $clients->total() }} client(s)</small>
            {{ $clients->links('pagination::bootstrap-4') }}
        </div>
    </div>

    {{-- Modale XL : fiche client en deux colonnes --}}
    <div class="modal fade" id="clientModal" tabindex="-1" aria-labelledby="clientModalTitre" aria-hidden="true"
        data-url-store="{{ route('admin.crm.clients.store') }}"
        data-url-fiche="{{ route('admin.crm.clients.show', '__ID__') }}"
        data-url-update="{{ route('admin.crm.clients.update', '__ID__') }}"
        data-peut-modifier="{{ $peutModifier ? '1' : '0' }}" data-peut-creer="{{ auth()->user()->can('crm-client-create') ? '1' : '0' }}">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="clientModalTitre">Nouveau client</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                </div>
                <div class="modal-body">
                    <form id="client-form" method="post" action="" data-crm-form data-apres="recharger" novalidate>
                        @csrf
                        <input type="hidden" name="_method" value="PUT" disabled>
                    </form>
                    <div class="row g-4">
                        <div class="col-lg-6">
                            <h6 class="mb-3">Coordonnées</h6>
                            <div class="row g-3">
                                <div class="col-md-6"><label class="form-label" for="c-nom">Nom *</label><input class="form-control" id="c-nom" name="nom" form="client-form" maxlength="150" required></div>
                                <div class="col-md-6"><label class="form-label" for="c-entreprise">Entreprise</label><input class="form-control" id="c-entreprise" name="entreprise" form="client-form" maxlength="150"></div>
                                <div class="col-md-6"><label class="form-label" for="c-telephone">Téléphone</label><input class="form-control" id="c-telephone" name="telephone" form="client-form" inputmode="tel" maxlength="30" placeholder="+229 01 00 00 00 00"></div>
                                <div class="col-md-6"><label class="form-label" for="c-whatsapp">WhatsApp</label><input class="form-control" id="c-whatsapp" name="whatsapp" form="client-form" inputmode="tel" maxlength="30"></div>
                                <div class="col-12"><label class="form-label" for="c-email">E-mail</label><input class="form-control" id="c-email" type="email" name="email" form="client-form" maxlength="191"></div>
                                <div class="col-md-8"><label class="form-label" for="c-adresse">Adresse</label><input class="form-control" id="c-adresse" name="adresse" form="client-form" maxlength="255"></div>
                                <div class="col-md-4"><label class="form-label" for="c-ville">Ville</label><input class="form-control" id="c-ville" name="ville" form="client-form" maxlength="100"></div>
                                <div class="col-md-4">
                                    <label class="form-label" for="c-statut">Statut *</label>
                                    <select class="form-select" id="c-statut" name="statut" form="client-form">
                                        @foreach (Client::STATUTS as $cle => $libelle)<option value="{{ $cle }}">{{ $libelle }}</option>@endforeach
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label" for="c-source">Source *</label>
                                    <select class="form-select" id="c-source" name="source" form="client-form">
                                        @foreach (Client::SOURCES as $cle => $libelle)<option value="{{ $cle }}">{{ $libelle }}</option>@endforeach
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label" for="c-responsable">Responsable</label>
                                    <select class="form-select" id="c-responsable" name="responsable_id" form="client-form">
                                        <option value="">— Aucun —</option>
                                        @foreach ($responsables as $r)<option value="{{ $r->id }}">{{ $r->name }}</option>@endforeach
                                    </select>
                                </div>
                                <div class="col-12">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" value="1" id="c-consentement" name="consentement_newsletter" form="client-form">
                                        <label class="form-check-label" for="c-consentement">Consentement à recevoir la newsletter</label>
                                    </div>
                                </div>
                                <div class="col-12 d-none" id="c-actions-rapides">
                                    <div class="crm-actions">
                                        <a class="btn btn-sm btn-outline-secondary" id="c-lien-tel" href="#"><i class="fas fa-phone"></i> Appeler</a>
                                        <a class="btn btn-sm btn-outline-success" id="c-lien-wa" href="#" target="_blank" rel="noopener noreferrer"><i class="fab fa-whatsapp"></i> WhatsApp</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <h6 class="mb-3">Suivi</h6>
                            <div class="mb-3"><label class="form-label" for="c-notes">Notes</label><textarea class="form-control" id="c-notes" name="notes" form="client-form" rows="3" maxlength="5000"></textarea></div>
                            <div class="mb-3"><label class="form-label" for="c-etiquettes">Étiquettes <small class="text-muted">(séparées par des virgules)</small></label><input class="form-control" id="c-etiquettes" name="etiquettes" form="client-form" placeholder="vip, devis, revendeur"></div>
                            <div id="client-historique"></div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer crm-modale-pied">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
                    <button type="submit" class="btn btn-primary" form="client-form" id="client-enregistrer">Enregistrer</button>
                </div>
            </div>
        </div>
    </div>

    @can('crm-client-import')
        <div class="modal fade" id="importModal" tabindex="-1" aria-labelledby="importModalTitre" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="importModalTitre">Importer des clients (CSV)</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                    </div>
                    <div class="modal-body">
                        <p class="small text-muted mb-2">
                            Fichier CSV (UTF-8, séparateur « ; » ou « , »), {{ config('crm.import.taille_max_ko') / 1024 }} Mo et {{ config('crm.import.lignes_max') }} lignes maximum.
                            Les doublons (même téléphone ou même e-mail) sont ignorés.
                            <a href="{{ route('admin.crm.clients.import.modele') }}">Télécharger le modèle CSV</a>
                        </p>
                        <form id="import-form" method="post" action="{{ route('admin.crm.clients.import') }}" enctype="multipart/form-data" data-crm-form novalidate>
                            @csrf
                            <div class="mb-3">
                                <label class="form-label" for="i-fichier">Fichier CSV *</label>
                                <input class="form-control" type="file" id="i-fichier" name="fichier" accept=".csv,text/csv">
                            </div>
                            <div class="form-check mb-3">
                                <input class="form-check-input" type="checkbox" value="1" id="i-annuler" name="tout_annuler">
                                <label class="form-check-label" for="i-annuler">Tout annuler si une ligne est en erreur</label>
                            </div>
                            <button type="submit" class="btn btn-primary">Lancer l’import</button>
                        </form>
                        <div id="import-rapport" class="mt-4"></div>
                    </div>
                </div>
            </div>
        </div>
    @endcan
@endsection

@push('post_scripts')
    <script src="{{ asset('backend/js/crm/crm.js') }}"></script>
    <script>
        (function () {
            'use strict';
            var modaleEl = document.getElementById('clientModal');
            var form = document.getElementById('client-form');
            var methode = form.querySelector('[name=_method]');
            var historique = document.getElementById('client-historique');
            var titre = document.getElementById('clientModalTitre');
            var enregistrer = document.getElementById('client-enregistrer');
            var champs = ['nom', 'entreprise', 'telephone', 'whatsapp', 'email', 'adresse', 'ville', 'statut', 'source', 'responsable_id', 'notes', 'etiquettes'];
            var idCourant = null;
            var modale = null;

            function url(modele, id) { return modaleEl.getAttribute(modele).replace('__ID__', id); }
            function champ(nom) { return form.elements[nom]; }

            function remplir(client) {
                champs.forEach(function (n) { champ(n).value = client[n] == null ? '' : client[n]; });
                champ('consentement_newsletter').checked = !!client.consentement_newsletter;
                document.getElementById('c-lien-tel').classList.toggle('d-none', !client.tel_url);
                document.getElementById('c-lien-tel').href = client.tel_url || '#';
                document.getElementById('c-lien-wa').classList.toggle('d-none', !client.whatsapp_url);
                document.getElementById('c-lien-wa').href = client.whatsapp_url || '#';
                document.getElementById('c-actions-rapides').classList.remove('d-none');
            }

            function reinitialiser() {
                CRM.effacerErreurs(form);
                form.reset();
                champ('statut').value = 'prospect';
                champ('source').value = 'autre';
                document.getElementById('c-actions-rapides').classList.add('d-none');
                historique.innerHTML = '<p class="text-muted small">Enregistrez le client pour suivre ses interactions, opportunités et relances.</p>';
            }

            function mode(idClient) {
                var edition = idClient !== null;
                var droit = modaleEl.getAttribute(edition ? 'data-peut-modifier' : 'data-peut-creer') === '1';
                form.action = edition ? url('data-url-update', idClient) : modaleEl.getAttribute('data-url-store');
                methode.disabled = !edition;
                titre.textContent = edition ? 'Fiche client' : 'Nouveau client';
                Array.prototype.forEach.call(form.elements, function (c) { c.disabled = c === methode ? !edition : !droit; });
                enregistrer.classList.toggle('d-none', !droit);
            }

            function charger(id) {
                return CRM.requete(url('data-url-fiche', id)).then(function (res) {
                    if (!res.ok) { CRM.toast('Client introuvable.', 'error'); return; }
                    remplir(res.donnees.client);
                    historique.innerHTML = res.donnees.html;
                });
            }

            function ouvrir(id) {
                idCourant = id;
                reinitialiser();
                mode(id);
                if (id !== null) { charger(id); }
                modale = modale || new bootstrap.Modal(modaleEl);
                modale.show();
            }

            document.addEventListener('click', function (e) {
                var declencheur = e.target.closest('[data-ouvrir-client]');
                if (declencheur) { e.preventDefault(); ouvrir(declencheur.getAttribute('data-ouvrir-client')); }
            });
            var nouveau = document.getElementById('btn-nouveau-client');
            if (nouveau) { nouveau.addEventListener('click', function () { ouvrir(null); }); }

            // Un ajout (interaction, opportunité, relance) rafraîchit la fiche ; la liste se recharge à la fermeture.
            historique.addEventListener('crm:succes', function () { if (idCourant !== null) { charger(idCourant); } });
            modaleEl.addEventListener('hidden.bs.modal', function () { if (CRM.sale) { window.location.reload(); } });

            // Import CSV : affichage du rapport
            var importForm = document.getElementById('import-form');
            if (importForm) {
                importForm.addEventListener('crm:succes', function (e) {
                    document.getElementById('import-rapport').innerHTML = e.detail.html;
                    importForm.reset();
                });
            }
        }());
    </script>
@endpush
