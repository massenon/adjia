{{-- Modale XL à deux colonnes : récapitulatif de la facture pro forma, puis formulaire d'encaissement. $document, $modes, $montants --}}
@php $ouvrir = $errors->any() && old('mode') !== null; @endphp
<div class="modal fade" id="modal-paiement" tabindex="-1" aria-labelledby="modal-paiement-titre" aria-hidden="true" @if ($ouvrir) data-ouvrir-erreur @endif>
    <div class="modal-dialog modal-xl modal-dialog-scrollable modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h5" id="modal-paiement-titre">Enregistrer un paiement : {{ $document->numero }}</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <form method="post" action="{{ route('admin.facturation.paiements.store', $document) }}" id="form-paiement" novalidate>
                @csrf
                <div class="modal-body">
                    <div class="fact-modal-cols">
                        <section aria-labelledby="pay-resume">
                            <h3 class="h6 mb-3" id="pay-resume">Situation de la facture pro forma</h3>
                            <div class="fact-modal-resume">
                                <p class="mb-1 text-muted">Reste à payer</p>
                                <p class="fact-solde mb-3">{{ $montants['solde'] }}</p>
                                <dl class="fact-kv mb-0">
                                    <dt>Client</dt><dd>{{ $document->client_nom }}</dd>
                                    <dt>Total TTC</dt><dd>{{ $montants['total_ttc'] }}</dd>
                                    <dt>Avoirs émis</dt><dd>{{ $montants['avoirs'] }}</dd>
                                    <dt>Déjà réglé</dt><dd>{{ $montants['paye'] }}</dd>
                                    @if ($document->date_echeance)<dt>Échéance</dt><dd>{{ $document->date_echeance->format('d/m/Y') }}</dd>@endif
                                </dl>
                            </div>
                            <p class="tf-hint mt-3">Un paiement partiel est possible. Le montant ne peut pas dépasser le reste à payer.</p>
                        </section>
                        <section aria-labelledby="pay-form">
                            <h3 class="h6 mb-3" id="pay-form">Paiement reçu</h3>
                            <div class="tf-field">
                                <label for="p-montant">Montant (FCFA) *</label>
                                <input id="p-montant" name="montant" inputmode="numeric" value="{{ old('montant', $document->solde()) }}" required @error('montant') aria-invalid="true" aria-describedby="p-montant-e" @enderror>
                                @error('montant')<span class="tf-error" id="p-montant-e">{{ $message }}</span>@enderror
                                <span class="tf-hint"><button type="button" class="btn btn-link p-0" data-montant-solde="{{ $document->solde() }}">Solder la facture pro forma</button></span>
                            </div>
                            <div class="tf-field">
                                <label for="p-date">Date du paiement *</label>
                                <input id="p-date" type="date" name="date_paiement" value="{{ old('date_paiement', today()->format('Y-m-d')) }}" max="{{ today()->format('Y-m-d') }}" required @error('date_paiement') aria-invalid="true" aria-describedby="p-date-e" @enderror>
                                @error('date_paiement')<span class="tf-error" id="p-date-e">{{ $message }}</span>@enderror
                            </div>
                            <div class="tf-field">
                                <label for="p-mode">Mode de paiement *</label>
                                <select id="p-mode" name="mode" required @error('mode') aria-invalid="true" aria-describedby="p-mode-e" @enderror>
                                    <option value="">Choisir</option>
                                    @foreach ($modes as $cle => $libelle)<option value="{{ $cle }}" @selected(old('mode') === $cle)>{{ $libelle }}</option>@endforeach
                                </select>
                                @error('mode')<span class="tf-error" id="p-mode-e">{{ $message }}</span>@enderror
                            </div>
                            <div class="tf-field">
                                <label for="p-ref">Référence (transaction, n° de chèque…)</label>
                                <input id="p-ref" name="reference" value="{{ old('reference') }}" maxlength="120">
                            </div>
                            <div class="tf-field mb-0">
                                <label for="p-notes">Note interne</label>
                                <input id="p-notes" name="notes" value="{{ old('notes') }}" maxlength="255">
                            </div>
                        </section>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="tf-btn btn-stroke" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="tf-btn btn-primary">Enregistrer le paiement</button>
                </div>
            </form>
        </div>
    </div>
</div>
