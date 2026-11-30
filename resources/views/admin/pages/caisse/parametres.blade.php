@extends('admin.master')
@section('title', $title)
@section('content')
    @include('admin.pages.caisse._nav', ['titre' => $title, 'actif' => 'parametres'])

    @if ($errors->any())<div class="adm-alert adm-alert--danger mb-30" role="alert"><i class="fas fa-circle-exclamation" aria-hidden="true"></i><span>Le formulaire contient des erreurs : corrigez les champs signalés.</span></div>@endif

    <form method="post" action="{{ route('admin.caisse.parametres.update') }}" novalidate class="mb-30">
        @csrf @method('PUT')
        <div class="fact-grid mb-30">
            <section class="adm-card span-6" aria-labelledby="pv-titre">
                <h2 class="adm-card__title" id="pv-titre">Points de vente</h2>
                @foreach ($pointsVente as $pv)
                    <fieldset class="mb-3 p-3 border rounded">
                        <legend class="h6">{{ $pv->nom }} <span class="text-muted">({{ $pv->code }})</span></legend>
                        <div class="tf-field"><label for="pv-nom-{{ $pv->id }}">Nom</label><input id="pv-nom-{{ $pv->id }}" name="points_vente[{{ $pv->id }}][nom]" value="{{ old('points_vente.' . $pv->id . '.nom', $pv->nom) }}" maxlength="120" required @error('points_vente.' . $pv->id . '.nom') aria-invalid="true" @enderror></div>
                        <div class="tf-field"><label for="pv-fmt-{{ $pv->id }}">Format du ticket</label><select id="pv-fmt-{{ $pv->id }}" name="points_vente[{{ $pv->id }}][format_ticket]">@foreach ($formats as $code => $l)<option value="{{ $code }}" @selected(old('points_vente.' . $pv->id . '.format_ticket', $pv->format_ticket) === (string) $code)>{{ $l }}</option>@endforeach</select></div>
                        <div class="tf-field"><label for="pv-emp-{{ $pv->id }}">Emplacement de stock</label><select id="pv-emp-{{ $pv->id }}" name="points_vente[{{ $pv->id }}][emplacement_id]"><option value="">Aucun (le stock n’est pas décompté)</option>@foreach ($emplacements as $e)<option value="{{ $e->id }}" @selected((int) old('points_vente.' . $pv->id . '.emplacement_id', $pv->emplacement_id) === $e->id)>{{ $e->nom }}</option>@endforeach</select><span class="tf-hint">Les articles suivis vendus ici sortent de cet emplacement.</span></div>
                        <div class="stk-cases"><label><input type="checkbox" name="points_vente[{{ $pv->id }}][actif]" value="1" @checked(old('points_vente.' . $pv->id . '.actif', $pv->actif))> Point de vente actif</label></div>
                    </fieldset>
                @endforeach
            </section>

            <div class="span-6">
                <section class="adm-card mb-30" aria-labelledby="rem-titre">
                    <h2 class="adm-card__title" id="rem-titre">Remises et verrouillage</h2>
                    <div class="tf-field"><label for="remise_ligne_max_pct">Plafond de remise par ligne (%) *</label><input id="remise_ligne_max_pct" name="remise_ligne_max_pct" inputmode="decimal" value="{{ old('remise_ligne_max_pct', $valeurs['remise_ligne_max_pct']) }}" required @error('remise_ligne_max_pct') aria-invalid="true" aria-describedby="rl-e" @enderror>@error('remise_ligne_max_pct')<span class="tf-error" id="rl-e">{{ $message }}</span>@enderror</div>
                    <div class="tf-field"><label for="remise_globale_max_pct">Plafond de remise globale (%) *</label><input id="remise_globale_max_pct" name="remise_globale_max_pct" inputmode="decimal" value="{{ old('remise_globale_max_pct', $valeurs['remise_globale_max_pct']) }}" required @error('remise_globale_max_pct') aria-invalid="true" aria-describedby="rg-e" @enderror>@error('remise_globale_max_pct')<span class="tf-error" id="rg-e">{{ $message }}</span>@enderror<span class="tf-hint">Seuls les utilisateurs ayant la permission « caisse-remise » peuvent accorder une remise, dans la limite de ces plafonds.</span></div>
                    <div class="tf-field mb-0"><label for="verrou_minutes">Verrouillage automatique de l’écran après (minutes) *</label><input id="verrou_minutes" name="verrou_minutes" inputmode="numeric" value="{{ old('verrou_minutes', $valeurs['verrou_minutes']) }}" required @error('verrou_minutes') aria-invalid="true" aria-describedby="vm-e" @enderror>@error('verrou_minutes')<span class="tf-error" id="vm-e">{{ $message }}</span>@enderror<span class="tf-hint">Chaque caissier définit son code PIN depuis l’écran de caisse (Menu &gt; Mon code PIN).</span></div>
                </section>
                <section class="adm-card" aria-labelledby="tk-titre">
                    <h2 class="adm-card__title" id="tk-titre">Textes du ticket</h2>
                    <div class="tf-field"><label for="ticket_entete">Message sous l’adresse (en-tête)</label><input id="ticket_entete" name="ticket_entete" maxlength="300" value="{{ old('ticket_entete', $valeurs['ticket_entete']) }}"></div>
                    <div class="tf-field"><label for="ticket_remerciement">Remerciement</label><input id="ticket_remerciement" name="ticket_remerciement" maxlength="200" value="{{ old('ticket_remerciement', $valeurs['ticket_remerciement']) }}"></div>
                    <div class="tf-field"><label for="ticket_pied">Pied de ticket (retours, horaires…)</label><input id="ticket_pied" name="ticket_pied" maxlength="300" value="{{ old('ticket_pied', $valeurs['ticket_pied']) }}"></div>
                    <div class="stk-cases"><label><input type="checkbox" name="ticket_qr" value="1" @checked(old('ticket_qr', $valeurs['ticket_qr']) == '1')> Imprimer un QR code vers la facture pro forma en ligne du client</label></div>
                    <p class="tf-hint mb-0">La raison sociale, l’adresse, l’IFU, le RCCM, le logo et la TVA viennent des paramètres de Facturation. Le ticket porte la mention « non fiscal » tant qu’aucun code e-MECeF n’est renseigné sur la facture pro forma.</p>
                </section>
            </div>
        </div>
        <div class="fact-bar"><span class="text-muted">Les modifications s’appliquent aux prochains tickets.</span><button type="submit" class="tf-btn btn-primary">Enregistrer les paramètres</button></div>
    </form>
@endsection
