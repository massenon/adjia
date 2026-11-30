{{-- Création d'un avoir (total ou partiel) sur une facture pro forma émise. $document, $restants (id de ligne => quantité encore créditable) --}}
@php $ouvrir = $errors->has('motif') || $errors->has('quantites.*'); @endphp
<div class="modal fade" id="modal-avoir" tabindex="-1" aria-labelledby="modal-avoir-titre" aria-hidden="true" @if ($ouvrir) data-ouvrir-erreur @endif>
    <div class="modal-dialog modal-xl modal-dialog-scrollable modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h5" id="modal-avoir-titre">Créer un avoir sur la facture pro forma {{ $document->numero }}</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <form method="post" action="{{ route('admin.facturation.documents.avoir', $document) }}" id="form-avoir" novalidate>
                @csrf
                <div class="modal-body">
                    <div class="fact-modal-cols">
                        <section aria-labelledby="av-choix">
                            <h3 class="h6 mb-3" id="av-choix">Nature de l’avoir</h3>
                            <fieldset class="tf-field">
                                <legend class="adm-sr-only">Type d’avoir</legend>
                                <label><input type="radio" name="type" value="total" @checked(old('type', 'total') === 'total') data-type-avoir> Avoir total (tout ce qui reste à créditer)</label>
                                <label><input type="radio" name="type" value="partiel" @checked(old('type') === 'partiel') data-type-avoir> Avoir partiel (choisir les quantités)</label>
                            </fieldset>
                            <div class="tf-field">
                                <label for="av-motif">Motif de l’avoir *</label>
                                <input id="av-motif" name="motif" maxlength="255" value="{{ old('motif') }}" required @error('motif') aria-invalid="true" aria-describedby="av-motif-e" @enderror>
                                @error('motif')<span class="tf-error" id="av-motif-e">{{ $message }}</span>@enderror
                            </div>
                            <p class="adm-note">L’avoir est créé en brouillon : vérifiez-le puis émettez-le. Une fois émis, la facture pro forma d’origine reste inchangée et son solde est ajusté automatiquement.</p>
                        </section>
                        <section aria-labelledby="av-lignes" id="av-zone-lignes" hidden>
                            <h3 class="h6 mb-3" id="av-lignes">Quantités à créditer</h3>
                            @foreach ($document->lignes as $l)
                                <div class="tf-field">
                                    <label for="av-q-{{ $l->id }}">{{ $l->designation }} <span class="text-muted">(restant : {{ str_replace('.', ',', $restants[$l->id] ?? '0') }} {{ $l->unite }})</span></label>
                                    <input id="av-q-{{ $l->id }}" name="quantites[{{ $l->id }}]" inputmode="decimal" value="{{ old('quantites.' . $l->id, 0) }}" @disabled(($restants[$l->id] ?? '0') === '0')>
                                </div>
                            @endforeach
                        </section>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="tf-btn btn-stroke" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="tf-btn btn-primary">Créer le brouillon d’avoir</button>
                </div>
            </form>
        </div>
    </div>
</div>
