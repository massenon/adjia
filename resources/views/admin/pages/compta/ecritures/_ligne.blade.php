{{-- Une ligne de la saisie d'écriture. Variables : $i (index ou __I__ pour le modèle), $l (compte, libelle, debit, credit, tiers_id, tiers_nom). --}}
@php
    $tiersTexte = ($l['tiers_nom'] ?? null) ? $l['tiers_nom'] . ($l['tiers_id'] ? ' [' . $l['tiers_id'] . ']' : '') : '';
    $erreur = fn (string $champ) => $i !== '__I__' ? $errors->first("lignes.$i.$champ") : '';
@endphp
<div class="cpt-ligne">
    <div class="tf-field cpt-col-compte">
        <label class="cpt-lbl" for="l{{ $i }}-compte">Compte</label>
        <input id="l{{ $i }}-compte" class="cpt-compte" name="lignes[{{ $i }}][compte]" value="{{ $l['compte'] }}" list="cpt-liste-comptes" autocomplete="off" placeholder="Code ou nom du compte" data-recherche="{{ route('admin.compta.recherche.comptes') }}" @if ($erreur('compte')) aria-invalid="true" @endif>
        @if ($erreur('compte'))<span class="tf-error">{{ $erreur('compte') }}</span>@endif
    </div>
    <div class="tf-field cpt-col-libelle">
        <label class="cpt-lbl" for="l{{ $i }}-libelle">Libellé de la ligne</label>
        <input id="l{{ $i }}-libelle" name="lignes[{{ $i }}][libelle]" value="{{ $l['libelle'] }}" maxlength="255" placeholder="Facultatif">
    </div>
    <div class="tf-field cpt-col-tiers" hidden>
        <label class="cpt-lbl" for="l{{ $i }}-tiers">Tiers</label>
        <input id="l{{ $i }}-tiers" class="cpt-tiers" value="{{ $tiersTexte }}" data-recherche="" list="cpt-liste-client" autocomplete="off" placeholder="Rechercher le client ou le fournisseur">
        <input type="hidden" class="cpt-tiers-id" name="lignes[{{ $i }}][tiers_id]" value="{{ $l['tiers_id'] }}">
    </div>
    <div class="tf-field">
        <label class="cpt-lbl" for="l{{ $i }}-debit">Débit (FCFA)</label>
        <input id="l{{ $i }}-debit" class="cpt-debit cpt-num" name="lignes[{{ $i }}][debit]" value="{{ $l['debit'] }}" inputmode="numeric" autocomplete="off" placeholder="0" @if ($erreur('debit')) aria-invalid="true" @endif>
        @if ($erreur('debit'))<span class="tf-error">{{ $erreur('debit') }}</span>@endif
    </div>
    <div class="tf-field">
        <label class="cpt-lbl" for="l{{ $i }}-credit">Crédit (FCFA)</label>
        <input id="l{{ $i }}-credit" class="cpt-credit cpt-num" name="lignes[{{ $i }}][credit]" value="{{ $l['credit'] }}" inputmode="numeric" autocomplete="off" placeholder="0" @if ($erreur('credit')) aria-invalid="true" @endif>
        @if ($erreur('credit'))<span class="tf-error">{{ $erreur('credit') }}</span>@endif
    </div>
    <div class="cpt-col-suppr"><button type="button" class="tf-btn btn-stroke btn-sm cpt-supprimer" aria-label="Supprimer cette ligne"><i class="fas fa-trash" aria-hidden="true"></i></button></div>
</div>
