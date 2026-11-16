{{-- Une ligne de l'éditeur. $i : index (ou __I__ pour le modèle), $l : valeurs, $erreurs : bag d'erreurs --}}
@php
    $err = fn (string $champ) => $erreurs->first("lignes.$i.$champ");
    $champ = fn (string $nom) => "lignes[$i][$nom]";
    $id = fn (string $nom) => "l-$i-$nom";
@endphp
<div class="fact-ligne" data-ligne>
    <input type="hidden" name="{{ $champ('produit_id') }}" value="{{ $l['produit_id'] ?? '' }}">
    <div class="tf-field fact-col-designation">
        <label class="fact-lbl" for="{{ $id('designation') }}">Désignation</label>
        <input id="{{ $id('designation') }}" name="{{ $champ('designation') }}" value="{{ $l['designation'] ?? '' }}" maxlength="190" required @if ($err('designation')) aria-invalid="true" aria-describedby="{{ $id('designation') }}-e" @endif>
        <label class="fact-lbl" for="{{ $id('description') }}">Description (facultative)</label>
        <textarea id="{{ $id('description') }}" name="{{ $champ('description') }}" maxlength="2000" rows="1" placeholder="Description (facultative)">{{ $l['description'] ?? '' }}</textarea>
        @if ($err('designation'))<span class="tf-error" id="{{ $id('designation') }}-e">{{ $err('designation') }}</span>@endif
    </div>
    <div class="tf-field">
        <label class="fact-lbl" for="{{ $id('quantite') }}">Quantité</label>
        <input id="{{ $id('quantite') }}" name="{{ $champ('quantite') }}" value="{{ $l['quantite'] ?? '1' }}" inputmode="decimal" required data-calc="quantite" @if ($err('quantite')) aria-invalid="true" aria-describedby="{{ $id('quantite') }}-e" @endif>
        @if ($err('quantite'))<span class="tf-error" id="{{ $id('quantite') }}-e">{{ $err('quantite') }}</span>@endif
    </div>
    <div class="tf-field">
        <label class="fact-lbl" for="{{ $id('unite') }}">Unité</label>
        <input id="{{ $id('unite') }}" name="{{ $champ('unite') }}" value="{{ $l['unite'] ?? 'unité' }}" maxlength="20">
    </div>
    <div class="tf-field">
        <label class="fact-lbl" for="{{ $id('prix') }}">Prix unitaire HT (FCFA)</label>
        <input id="{{ $id('prix') }}" name="{{ $champ('prix_unitaire') }}" value="{{ $l['prix_unitaire'] ?? '' }}" inputmode="numeric" required data-calc="prix" @if ($err('prix_unitaire')) aria-invalid="true" aria-describedby="{{ $id('prix') }}-e" @endif>
        @if ($err('prix_unitaire'))<span class="tf-error" id="{{ $id('prix') }}-e">{{ $err('prix_unitaire') }}</span>@endif
    </div>
    <div class="tf-field">
        <label class="fact-lbl" for="{{ $id('remise') }}">Remise (%)</label>
        <input id="{{ $id('remise') }}" name="{{ $champ('remise') }}" value="{{ $l['remise'] ?? '0' }}" inputmode="decimal" data-calc="remise" @if ($err('remise')) aria-invalid="true" aria-describedby="{{ $id('remise') }}-e" @endif>
        @if ($err('remise'))<span class="tf-error" id="{{ $id('remise') }}-e">{{ $err('remise') }}</span>@endif
    </div>
    <div class="tf-field fact-col-tva">
        <label class="fact-lbl" for="{{ $id('tva') }}">TVA (%)</label>
        <input id="{{ $id('tva') }}" name="{{ $champ('tva_taux') }}" value="{{ $l['tva_taux'] ?? '0' }}" inputmode="decimal" data-calc="tva" @if ($err('tva_taux')) aria-invalid="true" aria-describedby="{{ $id('tva') }}-e" @endif>
        @if ($err('tva_taux'))<span class="tf-error" id="{{ $id('tva') }}-e">{{ $err('tva_taux') }}</span>@endif
    </div>
    <div class="fact-col-total">
        <span class="fact-lbl">Total HT</span>
        <div class="fact-total" data-total-ligne aria-live="off">0</div>
    </div>
    <div class="fact-col-suppr">
        <button type="button" class="adm-iconbtn" data-supprimer-ligne aria-label="Supprimer cette ligne"><i class="fas fa-trash-alt" aria-hidden="true"></i></button>
    </div>
</div>
