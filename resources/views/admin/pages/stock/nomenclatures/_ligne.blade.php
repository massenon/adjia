{{-- Une matière de nomenclature. $i : index (ou __I__), $l : valeurs, $noms : libellés des articles, $erreurs : bag d'erreurs --}}
@php
    $err = fn (string $champ) => $erreurs->first("lignes.$i.$champ");
    $id = fn (string $nom) => "n-$i-$nom";
    $composantId = $l['composant_id'] ?? null;
@endphp
<div class="stk-ligne" data-ligne>
    <div class="tf-field stk-col-large">
        <label class="stk-lbl" for="{{ $id('composant') }}">Matière</label>
        <select id="{{ $id('composant') }}" name="lignes[{{ $i }}][composant_id]" data-stk-article data-type="composants" data-url="{{ route('admin.stock.recherche.articles') }}" data-placeholder="Rechercher une matière" style="width:100%" required @if ($err('composant_id')) aria-invalid="true" aria-describedby="{{ $id('composant') }}-e" @endif>
            @if ($composantId)<option value="{{ $composantId }}" selected>{{ $l['designation'] ?? ($noms[$composantId] ?? 'Article n° ' . $composantId) }}</option>@endif
        </select>
        @if ($err('composant_id'))<span class="tf-error" id="{{ $id('composant') }}-e">{{ $err('composant_id') }}</span>@endif
    </div>
    <div class="tf-field">
        <label class="stk-lbl" for="{{ $id('quantite') }}">Quantité par unité</label>
        <input id="{{ $id('quantite') }}" name="lignes[{{ $i }}][quantite]" value="{{ $l['quantite'] ?? '' }}" inputmode="decimal" required data-calc="quantite" @if ($err('quantite')) aria-invalid="true" aria-describedby="{{ $id('quantite') }}-e" @endif>
        @if ($err('quantite'))<span class="tf-error" id="{{ $id('quantite') }}-e">{{ $err('quantite') }}</span>@endif
    </div>
    <div class="tf-field">
        <label class="stk-lbl" for="{{ $id('perte') }}">Perte (%)</label>
        <input id="{{ $id('perte') }}" name="lignes[{{ $i }}][perte_pct]" value="{{ $l['perte_pct'] ?? '0' }}" inputmode="decimal" @if ($err('perte_pct')) aria-invalid="true" aria-describedby="{{ $id('perte') }}-e" @endif>
        @if ($err('perte_pct'))<span class="tf-error" id="{{ $id('perte') }}-e">{{ $err('perte_pct') }}</span>@endif
    </div>
    <div><button type="button" class="adm-iconbtn" data-supprimer-ligne aria-label="Supprimer cette matière"><i class="fas fa-trash-alt" aria-hidden="true"></i></button></div>
</div>
