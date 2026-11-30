@extends('admin.master', ['menu' => 'ventes', 'submenu' => 'facturation'])
@section('title', $title)
@php
    $val = fn (string $nom) => old($nom, $p[$nom] ?? '');
@endphp
@section('content')
    @include('admin.pages.facturation._nav', ['titre' => $title, 'actif' => 'parametres'])

    <form method="post" action="{{ route('admin.facturation.parametres.update') }}" enctype="multipart/form-data" novalidate>
        @csrf @method('PUT')
        <div class="fact-grid mb-30">
            <section class="adm-card span-6" aria-labelledby="s-societe">
                <h2 class="adm-card__title" id="s-societe">Société</h2>
                @foreach ([['raison_sociale', 'Raison sociale *', 'text'], ['adresse', 'Adresse', 'text'], ['telephone', 'Téléphone', 'text'], ['email', 'E-mail', 'email'], ['ifu', 'IFU (identifiant fiscal unique)', 'text'], ['rccm', 'RCCM', 'text']] as [$nom, $libelle, $type])
                    <div class="tf-field">
                        <label for="{{ $nom }}">{{ $libelle }}</label>
                        <input id="{{ $nom }}" type="{{ $type }}" name="{{ $nom }}" value="{{ $val($nom) }}" @if ($nom === 'raison_sociale') required @endif @error($nom) aria-invalid="true" aria-describedby="{{ $nom }}-e" @enderror>
                        @error($nom)<span class="tf-error" id="{{ $nom }}-e">{{ $message }}</span>@enderror
                        @if ($nom === 'ifu')<span class="tf-hint">À saisir tel qu’indiqué par la DGI ; jamais pré-rempli.</span>@endif
                    </div>
                @endforeach
                <div class="tf-field">
                    <label for="logo">Logo (PNG ou JPEG, 1 Mo maximum)</label>
                    <input id="logo" type="file" name="logo" accept="image/png,image/jpeg" @error('logo') aria-invalid="true" aria-describedby="logo-e" @enderror>
                    @error('logo')<span class="tf-error" id="logo-e">{{ $message }}</span>@enderror
                    @if ($logo)
                        <img src="{{ $logo }}" alt="Logo actuel utilisé sur les documents" style="max-height:56px;max-width:200px;margin-top:8px">
                        <label><input type="checkbox" name="supprimer_logo" value="1"> Supprimer ce logo (le logo du site sera utilisé)</label>
                    @else
                        <span class="tf-hint">Sans logo propre, le logo du site est utilisé.</span>
                    @endif
                </div>
            </section>

            <section class="adm-card span-6" aria-labelledby="s-tva">
                <h2 class="adm-card__title" id="s-tva">TVA</h2>
                <fieldset class="tf-field">
                    <legend class="form-label">Régime de TVA</legend>
                    <label><input type="radio" name="tva_active" value="1" @checked($val('tva_active') === '1')> Assujetti : la TVA s’ajoute aux lignes</label>
                    <label><input type="radio" name="tva_active" value="0" @checked($val('tva_active') === '0')> Non assujetti : documents émis sans TVA</label>
                </fieldset>
                <div class="tf-field">
                    <label for="tva_taux">Taux de TVA par défaut (%)</label>
                    <input id="tva_taux" name="tva_taux" inputmode="decimal" value="{{ $val('tva_taux') }}" @error('tva_taux') aria-invalid="true" aria-describedby="tva_taux-e" @enderror>
                    @error('tva_taux')<span class="tf-error" id="tva_taux-e">{{ $message }}</span>@enderror
                    <span class="tf-hint">18 % est proposé pour le Bénin : à confirmer avec votre comptable. Le taux reste modifiable ligne par ligne.</span>
                </div>
                <div class="tf-field">
                    <label for="mention_sans_tva">Mention affichée quand la TVA est désactivée</label>
                    <input id="mention_sans_tva" name="mention_sans_tva" value="{{ $val('mention_sans_tva') }}">
                </div>
                <h2 class="adm-card__title mt-4" id="s-num">Numérotation</h2>
                <p class="tf-hint">Format : PRÉFIXE-ANNÉE-0001, séquentiel sans trou, par type et par année. Un changement de préfixe ne touche que les prochains documents.</p>
                <div class="d-flex flex-wrap gap-3">
                    @foreach ([['prefixe_devis', 'Devis'], ['prefixe_facture', 'Factures pro forma'], ['prefixe_avoir', 'Avoirs']] as [$nom, $libelle])
                        <div class="tf-field" style="flex:1 1 120px">
                            <label for="{{ $nom }}">{{ $libelle }}</label>
                            <input id="{{ $nom }}" name="{{ $nom }}" value="{{ $val($nom) }}" maxlength="8" required @error($nom) aria-invalid="true" aria-describedby="{{ $nom }}-e" @enderror>
                            @error($nom)<span class="tf-error" id="{{ $nom }}-e">{{ $message }}</span>@enderror
                        </div>
                    @endforeach
                </div>
            </section>

            <section class="adm-card span-6" aria-labelledby="s-paiement">
                <h2 class="adm-card__title" id="s-paiement">Encaissement</h2>
                <div class="tf-field"><label for="coordonnees_bancaires">Coordonnées bancaires (banque, RIB / IBAN)</label><textarea id="coordonnees_bancaires" name="coordonnees_bancaires" rows="3">{{ $val('coordonnees_bancaires') }}</textarea></div>
                <div class="tf-field"><label for="mobile_money">Mobile Money (opérateur, numéro, nom du compte)</label><textarea id="mobile_money" name="mobile_money" rows="3">{{ $val('mobile_money') }}</textarea></div>
                <div class="tf-field"><label for="conditions_paiement">Conditions de paiement par défaut (factures pro forma)</label><textarea id="conditions_paiement" name="conditions_paiement" rows="3">{{ $val('conditions_paiement') }}</textarea></div>
                <div class="tf-field"><label for="conditions_devis">Conditions par défaut (devis)</label><textarea id="conditions_devis" name="conditions_devis" rows="3">{{ $val('conditions_devis') }}</textarea></div>
            </section>

            <section class="adm-card span-6" aria-labelledby="s-mentions">
                <h2 class="adm-card__title" id="s-mentions">Mentions et délais</h2>
                <div class="tf-field">
                    <label for="mention_pro_forma">Mention des factures pro forma (PDF, page client, reçu) *</label>
                    <textarea id="mention_pro_forma" name="mention_pro_forma" rows="2" maxlength="500" required @error('mention_pro_forma') aria-invalid="true" aria-describedby="mention_pro_forma-e" @enderror>{{ $val('mention_pro_forma') }}</textarea>
                    @error('mention_pro_forma')<span class="tf-error" id="mention_pro_forma-e">{{ $message }}</span>@enderror
                    <span class="tf-hint">Imprimée de façon visible sur chaque facture pro forma. La modifier ne change que les prochains documents émis.</span>
                </div>
                <div class="tf-field">
                    <label for="mentions_legales">Mentions légales (pied de page des documents)</label>
                    <textarea id="mentions_legales" name="mentions_legales" rows="4">{{ $val('mentions_legales') }}</textarea>
                    <span class="tf-hint">Forme juridique, capital, pénalités de retard… à faire valider par votre comptable.</span>
                </div>
                @foreach ([['delai_echeance_jours', 'Délai de paiement par défaut des factures pro forma (jours)'], ['validite_devis_jours', 'Durée de validité des devis (jours)'], ['lien_validite_jours', 'Durée de validité du lien client (jours)']] as [$nom, $libelle])
                    <div class="tf-field">
                        <label for="{{ $nom }}">{{ $libelle }}</label>
                        <input id="{{ $nom }}" name="{{ $nom }}" inputmode="numeric" value="{{ $val($nom) }}" required @error($nom) aria-invalid="true" aria-describedby="{{ $nom }}-e" @enderror>
                        @error($nom)<span class="tf-error" id="{{ $nom }}-e">{{ $message }}</span>@enderror
                    </div>
                @endforeach
            </section>
        </div>
        <div class="fact-bar">
            <span class="text-muted">Les documents déjà émis conservent les paramètres de leur date d’émission.</span>
            <button type="submit" class="tf-btn btn-primary">Enregistrer les paramètres</button>
        </div>
    </form>
@endsection
