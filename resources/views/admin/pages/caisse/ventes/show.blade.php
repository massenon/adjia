@extends('admin.master')
@section('title', $title)
@php
    use App\Support\Facturation\Money;
    use App\Models\Caisse\Vente;
    $etat = $vente->etat();
    $retournables = $vente->lignes->where('type', 'article');
@endphp
@section('content')
    @include('admin.pages.caisse._nav', ['titre' => $title, 'actif' => 'ventes'])

    <div class="fact-fiche">
        <div>
            <section class="adm-card mb-30" aria-labelledby="v-lignes">
                <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
                    <h2 class="adm-card__title mb-0" id="v-lignes">Articles vendus</h2>
                    <span class="adm-badge {{ ['valide' => 'adm-badge--success', 'retour_partiel' => 'adm-badge--warning', 'annulee' => 'adm-badge--danger'][$etat] }}">{{ Vente::ETATS[$etat] }}</span>
                </div>
                <div class="table-responsive">
                    <table class="table fact-table">
                        <caption class="adm-sr-only">Lignes de la vente {{ $vente->reference() }}</caption>
                        <thead><tr><th scope="col">Désignation</th><th scope="col" class="fact-num">Quantité</th><th scope="col" class="fact-num">Prix unitaire</th><th scope="col" class="fact-num">Remise</th><th scope="col" class="fact-num">Total HT</th></tr></thead>
                        <tbody>
                        @foreach ($vente->lignes as $l)
                            <tr>
                                <td>{{ $l->designation }}@if ($l->libre)<span class="adm-badge adm-badge--muted">Ligne libre</span>@endif @if ($l->suivi)<span class="adm-badge adm-badge--info">Stock décompté</span>@endif</td>
                                <td class="fact-num">{{ $l->type === 'remise' ? '' : rtrim(rtrim((string) $l->quantite, '0'), '.') }}</td>
                                <td class="fact-num">{{ $l->type === 'remise' ? '' : Money::nombre($l->prix_unitaire) }}</td>
                                <td class="fact-num">{{ (float) $l->remise > 0 ? rtrim(rtrim((string) $l->remise, '0'), '.') . ' %' : '' }}</td>
                                <td class="fact-num">{{ Money::nombre($l->total_ht) }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="fact-totaux mt-3"><dl>
                    @if ($vente->remise_totale > 0)<div class="fact-ligne-total"><dt>Remises</dt><dd>-{{ Money::fcfa($vente->remise_totale) }}</dd></div>@endif
                    @if ($vente->document?->tva_active)<div class="fact-ligne-total"><dt>Total HT</dt><dd>{{ Money::fcfa($vente->total_ht) }}</dd></div><div class="fact-ligne-total"><dt>TVA</dt><dd>{{ Money::fcfa($vente->total_tva) }}</dd></div>@endif
                    <div class="fact-ligne-total ttc"><dt>Total TTC</dt><dd>{{ Money::fcfa($vente->total_ttc) }}</dd></div>
                </dl></div>
            </section>

            @if ($vente->avertissements)
                <section class="adm-card mb-30" aria-labelledby="v-avert">
                    <h2 class="adm-card__title" id="v-avert">Avertissements</h2>
                    <ul class="adm-list">
                        @foreach ($vente->avertissements as $a)
                            <li><span>
                                @if (($a['type'] ?? '') === 'stock_insuffisant')Stock insuffisant pour « {{ $a['article'] }} » (disponible {{ $a['disponible'] }}, vendu {{ $a['demande'] }}) : vérifiez l’inventaire.
                                @elseif (($a['type'] ?? '') === 'prix_different')Prix différent du catalogue pour « {{ $a['article'] }} » : catalogue {{ Money::fcfa($a['catalogue']) }}, vendu {{ Money::fcfa($a['vendu']) }}.
                                @else{{ $a['detail'] ?? 'Avertissement' }}@endif
                            </span></li>
                        @endforeach
                    </ul>
                </section>
            @endif

            @if ($vente->retours->isNotEmpty())
                <section class="adm-card mb-30" aria-labelledby="v-retours">
                    <h2 class="adm-card__title" id="v-retours">Retours</h2>
                    <div class="table-responsive"><table class="table fact-table"><caption class="adm-sr-only">Retours de cette vente</caption>
                        <thead><tr><th scope="col">Date</th><th scope="col">Avoir</th><th scope="col">Motif</th><th scope="col">Par</th><th scope="col" class="fact-num">Montant</th></tr></thead>
                        <tbody>@foreach ($vente->retours as $r)<tr><td>{{ $r->created_at->format('d/m/Y H:i') }}</td><td>@can('facturation-list')<a href="{{ route('admin.facturation.documents.show', $r->avoir_id) }}">{{ $r->avoir?->numero }}</a>@else{{ $r->avoir?->numero }}@endcan</td><td>{{ $r->motif }}</td><td>{{ $r->auteur?->name }}</td><td class="fact-num">{{ Money::fcfa($r->montant) }}</td></tr>@endforeach</tbody></table></div>
                </section>
            @endif
        </div>

        <aside>
            <section class="adm-card mb-30" aria-labelledby="v-infos">
                <h2 class="adm-card__title" id="v-infos">Informations</h2>
                <dl class="fact-kv">
                    <dt>Ticket</dt><dd>{{ $vente->ticket_numero }}</dd>
                    @if ($vente->numero_provisoire)<dt>N° provisoire</dt><dd>{{ $vente->numero_provisoire }}</dd>@endif
                    <dt>Facture</dt><dd>@can('facturation-list')<a href="{{ route('admin.facturation.documents.show', $vente->document_id) }}">{{ $vente->document?->numero }}</a>@else{{ $vente->document?->numero }}@endcan</dd>
                    <dt>Date</dt><dd>{{ $vente->vendu_le->format('d/m/Y H:i') }}</dd>
                    <dt>Point de vente</dt><dd>{{ $vente->pointVente?->nom }}</dd>
                    <dt>Caissier</dt><dd>{{ $vente->caissier?->name }}</dd>
                    <dt>Session</dt><dd>@can('caisse-rapports')<a href="{{ route('admin.caisse.sessions.show', $vente->session_id) }}">{{ $vente->session?->numero_z ?? 'En cours' }}</a>@else{{ $vente->session?->numero_z ?? 'En cours' }}@endcan</dd>
                    <dt>Client</dt><dd>{{ $vente->client_nom ?? 'Comptoir' }}@if ($vente->client_telephone)<br>{{ $vente->client_telephone }}@endif</dd>
                    <dt>Saisie</dt><dd>{{ $vente->hors_ligne ? 'Hors ligne, synchronisée le ' . $vente->synchronise_le?->format('d/m/Y H:i') : 'En ligne' }}</dd>
                    @if ($vente->note)<dt>Note</dt><dd>{{ $vente->note }}</dd>@endif
                </dl>
            </section>

            <section class="adm-card mb-30" aria-labelledby="v-paiements">
                <h2 class="adm-card__title" id="v-paiements">Paiements</h2>
                <ul class="adm-list">
                    @foreach ($vente->paiements as $p)<li><span>{{ $p->libelleMode() }}@if ($p->reference)<span class="small text-muted d-block">Réf. {{ $p->reference }}</span>@endif</span><strong>{{ Money::fcfa($p->montant) }}</strong></li>@endforeach
                    @if ($vente->rendu > 0)<li><span>Espèces reçues</span><span>{{ Money::fcfa($vente->montant_recu) }}</span></li><li><span>Monnaie rendue</span><span>{{ Money::fcfa($vente->rendu) }}</span></li>@endif
                </ul>
            </section>

            <section class="adm-card mb-30" aria-labelledby="v-actions">
                <h2 class="adm-card__title" id="v-actions">Reçu et réimpression</h2>
                <div class="fact-actions mb-3">
                    <a class="tf-btn btn-primary btn-sm" href="{{ route('admin.caisse.ventes.ticket', ['vente' => $vente, 'duplicata' => 1]) }}" target="_blank" rel="noopener"><i class="fas fa-print" aria-hidden="true"></i> Réimprimer le ticket (DUPLICATA)</a>
                    <a class="tf-btn btn-stroke btn-sm" href="{{ route('admin.caisse.ventes.recu', $vente) }}" target="_blank" rel="noopener">Reçu PDF (A5)</a>
                    <a class="tf-btn btn-stroke btn-sm" href="{{ route('admin.caisse.ventes.recu', ['vente' => $vente, 'papier' => 'A4']) }}" target="_blank" rel="noopener">Reçu PDF (A4)</a>
                    <a class="tf-btn btn-stroke btn-sm" href="{{ route('admin.caisse.ventes.facture', $vente) }}" target="_blank" rel="noopener">Facture PDF</a>
                </div>
                <form method="post" action="{{ route('admin.caisse.ventes.whatsapp', $vente) }}" target="_blank" class="mb-3" novalidate>
                    @csrf
                    <div class="tf-field"><label for="wa-tel">Numéro WhatsApp du client</label><input id="wa-tel" type="tel" name="telephone" value="{{ $vente->client_telephone }}" maxlength="30" placeholder="+229 …"></div>
                    <button type="submit" class="tf-btn btn-stroke btn-sm"><i class="fab fa-whatsapp" aria-hidden="true"></i> Envoyer sur WhatsApp<span class="adm-sr-only"> (s’ouvre dans un nouvel onglet)</span></button>
                </form>
                <form method="post" action="{{ route('admin.caisse.ventes.email', $vente) }}" novalidate>
                    @csrf
                    <div class="tf-field"><label for="em-email">Adresse e-mail du client</label><input id="em-email" type="email" name="email" value="{{ old('email', $vente->client?->email) }}" maxlength="191" @error('email') aria-invalid="true" aria-describedby="em-e" @enderror>@error('email')<span class="tf-error" id="em-e">{{ $message }}</span>@enderror</div>
                    <button type="submit" class="tf-btn btn-stroke btn-sm"><i class="fas fa-envelope" aria-hidden="true"></i> Envoyer par e-mail</button>
                </form>
            </section>

            @if ($peutRetourner)
                <section class="adm-card" aria-labelledby="v-retour">
                    <h2 class="adm-card__title" id="v-retour">Retour ou annulation</h2>
                    <p class="text-muted">Un retour émet un avoir, remet les articles suivis en stock et enregistre le remboursement dans la caisse actuellement ouverte.</p>
                    <button type="button" class="tf-btn btn-danger btn-sm" data-bs-toggle="modal" data-bs-target="#modal-retour">Enregistrer un retour</button>
                </section>
            @endif
        </aside>
    </div>

    @if ($peutRetourner)
        <div class="modal fade" id="modal-retour" tabindex="-1" aria-labelledby="modal-retour-titre" aria-hidden="true" @if ($errors->any() && old('motif') !== null) data-ouvrir-erreur @endif>
            <div class="modal-dialog modal-xl modal-dialog-scrollable modal-dialog-centered"><div class="modal-content">
                <div class="modal-header"><h2 class="modal-title h5" id="modal-retour-titre">Retour : {{ $vente->reference() }}</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button></div>
                <form method="post" action="{{ route('admin.caisse.ventes.retour', $vente) }}" novalidate>
                    @csrf
                    <div class="modal-body"><div class="fact-modal-cols">
                        <section aria-labelledby="ret-lignes">
                            <h3 class="h6 mb-3" id="ret-lignes">Quantités retournées</h3>
                            <div class="stk-cases mb-3"><label><input type="checkbox" name="tout" value="1" @checked(old('tout')) id="ret-tout"> Retour total (tout ce qui reste)</label></div>
                            @foreach ($retournables as $l)
                                <div class="tf-field"><label for="ret-q-{{ $l->id }}">{{ $l->designation }} (vendu : {{ rtrim(rtrim((string) $l->quantite, '0'), '.') }})</label>
                                    <input id="ret-q-{{ $l->id }}" name="quantites[{{ $l->id }}]" inputmode="decimal" value="{{ old('quantites.' . $l->id, 0) }}"></div>
                            @endforeach
                            <p class="tf-hint">Les quantités déjà retournées sont déduites automatiquement. La remise globale éventuelle est remboursée au prorata.</p>
                        </section>
                        <section aria-labelledby="ret-form">
                            <h3 class="h6 mb-3" id="ret-form">Motif et remboursement</h3>
                            <div class="tf-field"><label for="ret-motif">Motif du retour *</label><input id="ret-motif" name="motif" maxlength="255" required value="{{ old('motif') }}" @error('motif') aria-invalid="true" aria-describedby="ret-motif-e" @enderror>@error('motif')<span class="tf-error" id="ret-motif-e">{{ $message }}</span>@enderror</div>
                            <div class="tf-field"><label for="ret-mode">Remboursé en</label><select id="ret-mode" name="mode">@foreach ($modes as $code => $m)<option value="{{ $code }}" @selected(old('mode', 'especes') === $code)>{{ $m['label'] }}</option>@endforeach</select></div>
                            <p class="tf-hint">Une caisse doit être ouverte sur « {{ $vente->pointVente?->nom }} ». L’opération est tracée dans le journal d’audit.</p>
                        </section>
                    </div></div>
                    <div class="modal-footer"><button type="button" class="tf-btn btn-stroke" data-bs-dismiss="modal">Annuler</button><button type="submit" class="tf-btn btn-danger">Valider le retour</button></div>
                </form>
            </div></div>
        </div>
    @endif
@endsection

@push('post_scripts')
    <script>
        (function () {
            var m = document.querySelector('#modal-retour[data-ouvrir-erreur]');
            if (m && window.bootstrap) { new bootstrap.Modal(m).show(); } else if (m && window.jQuery) { jQuery(m).modal('show'); }
        }());
    </script>
@endpush
