{{-- Une ligne de l'éditeur de bon de commande. $i : index (ou __I__), $l : valeurs, $noms : libellés des articles, $erreurs : bag d'erreurs --}}
@php
    $err = fn (string $champ) => $erreurs->first("lignes.$i.$champ");
    $id = fn (string $nom) => "l-$i-$nom";
    $articleId = $l['article_id'] ?? null;
@endphp
<div class="stk-ligne" data-ligne>
    <div class="tf-field stk-col-large">
        <label class="stk-lbl" for="{{ $id('article') }}">Article</label>
        <select id="{{ $id('article') }}" name="lignes[{{ $i }}][article_id]" data-stk-article data-url="{{ route('admin.stock.recherche.articles') }}" data-fournisseur="#fournisseur_id" data-placeholder="Rechercher un article" style="width:100%" required @if ($err('article_id')) aria-invalid="true" aria-describedby="{{ $id('article') }}-e" @endif>
            @if ($articleId)<option value="{{ $articleId }}" selected>{{ $l['designation'] ?? ($noms[$articleId] ?? 'Article n° ' . $articleId) }}</option>@endif
        </select>
        @if ($err('article_id'))<span class="tf-error" id="{{ $id('article') }}-e">{{ $err('article_id') }}</span>@endif
    </div>
    <div class="tf-field">
        <label class="stk-lbl" for="{{ $id('quantite') }}">Quantité</label>
        <input id="{{ $id('quantite') }}" name="lignes[{{ $i }}][quantite]" value="{{ $l['quantite'] ?? '1' }}" inputmode="decimal" required data-calc="quantite" @if ($err('quantite')) aria-invalid="true" aria-describedby="{{ $id('quantite') }}-e" @endif>
        @if ($err('quantite'))<span class="tf-error" id="{{ $id('quantite') }}-e">{{ $err('quantite') }}</span>@endif
    </div>
    <div class="tf-field">
        <span class="stk-lbl">Unité</span>
        <div class="pt-2" data-unite>{{ $l['unite'] ?? '' }}</div>
    </div>
    <div class="tf-field">
        <label class="stk-lbl" for="{{ $id('prix') }}">Prix unitaire (FCFA)</label>
        <input id="{{ $id('prix') }}" name="lignes[{{ $i }}][prix_unitaire]" value="{{ $l['prix_unitaire'] ?? '' }}" inputmode="numeric" required data-calc="prix" @if ($err('prix_unitaire')) aria-invalid="true" aria-describedby="{{ $id('prix') }}-e" @endif>
        @if ($err('prix_unitaire'))<span class="tf-error" id="{{ $id('prix') }}-e">{{ $err('prix_unitaire') }}</span>@endif
    </div>
    <div><span class="stk-lbl">Total</span><div class="stk-total" data-total-ligne>0</div></div>
    <div><button type="button" class="adm-iconbtn" data-supprimer-ligne aria-label="Supprimer cette ligne"><i class="fas fa-trash-alt" aria-hidden="true"></i></button></div>
</div>
