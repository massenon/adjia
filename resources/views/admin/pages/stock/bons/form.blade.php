@extends('admin.master')
@section('title', $title)
@php
    $b = $bon;
    $action = $b->exists ? route('admin.stock.bons.update', $b) : route('admin.stock.bons.store');
    $v = fn (string $champ, $defaut = '') => old($champ, $b->{$champ} ?? $defaut);
    $livraison = old('date_livraison_prevue', $b->date_livraison_prevue?->format('Y-m-d'));
    $vide = [['quantite' => '1']];
@endphp
@section('content')
    @include('admin.pages.stock._nav', ['titre' => $title, 'actif' => 'bons'])

    @if ($errors->any())<div class="adm-alert adm-alert--danger mb-30" role="alert"><i class="fas fa-circle-exclamation" aria-hidden="true"></i><span>Le formulaire contient des erreurs : corrigez les champs signalés.</span></div>@endif

    <form method="post" action="{{ $action }}" id="bon-form" novalidate>
        @csrf
        @if ($b->exists) @method('PUT') @endif

        <div class="stk-grille-2 mb-30">
            <section class="adm-card" aria-labelledby="four-titre">
                <h2 class="adm-card__title" id="four-titre">Fournisseur et livraison</h2>
                <div class="tf-field">
                    <label for="fournisseur_id">Fournisseur *</label>
                    <select id="fournisseur_id" name="fournisseur_id" required @error('fournisseur_id') aria-invalid="true" aria-describedby="fournisseur_id-e" @enderror>
                        <option value="">Choisir un fournisseur</option>
                        @foreach ($fournisseurs as $f)<option value="{{ $f->id }}" @selected((string) $v('fournisseur_id') === (string) $f->id)>{{ $f->raison_sociale }}</option>@endforeach
                    </select>
                    @error('fournisseur_id')<span class="tf-error" id="fournisseur_id-e">{{ $message }}</span>@enderror
                    <span class="tf-hint">Le prix de chaque article se pré-remplit avec le prix connu de ce fournisseur.</span>
                </div>
                <div class="tf-field">
                    <label for="emplacement_id">Livrer à</label>
                    <select id="emplacement_id" name="emplacement_id">@foreach ($emplacements as $e)<option value="{{ $e->id }}" @selected((string) $v('emplacement_id') === (string) $e->id)>{{ $e->nom }}</option>@endforeach</select>
                </div>
                <div class="tf-field">
                    <label for="date_livraison_prevue">Livraison souhaitée le</label>
                    <input id="date_livraison_prevue" type="date" name="date_livraison_prevue" value="{{ $livraison }}" @error('date_livraison_prevue') aria-invalid="true" aria-describedby="liv-e" @enderror>
                    @error('date_livraison_prevue')<span class="tf-error" id="liv-e">{{ $message }}</span>@enderror
                    <span class="tf-hint">Un bon dont cette date est dépassée sans réception complète est signalé « en retard ».</span>
                </div>
                <div class="tf-field mb-0">
                    <label for="tva_taux">TVA sur achats (%)</label>
                    <input id="tva_taux" type="text" inputmode="decimal" name="tva_taux" value="{{ old('tva_taux', $b->tva_taux) }}" @error('tva_taux') aria-invalid="true" aria-describedby="tva-e" @enderror>
                    @error('tva_taux')<span class="tf-error" id="tva-e">{{ $message }}</span>@enderror
                    <span class="tf-hint">Facultatif, pour la comptabilité : à renseigner seulement si le fournisseur facture la TVA (les prix du bon sont alors hors taxes). Vide : pas de TVA récupérable.</span>
                </div>
            </section>
            <section class="adm-card" aria-labelledby="cond-titre">
                <h2 class="adm-card__title" id="cond-titre">Conditions et notes</h2>
                <div class="tf-field"><label for="conditions">Conditions (imprimées sur le bon)</label><textarea id="conditions" name="conditions" rows="3" maxlength="3000">{{ $v('conditions') }}</textarea></div>
                <div class="tf-field mb-0"><label for="notes">Notes</label><textarea id="notes" name="notes" rows="3" maxlength="3000">{{ $v('notes') }}</textarea></div>
            </section>
        </div>

        <section class="adm-card mb-30" aria-labelledby="lignes-titre">
            <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
                <h2 class="adm-card__title mb-0" id="lignes-titre">Lignes</h2>
                <button type="button" class="tf-btn btn-stroke btn-sm" data-stk-ajouter="bon-modele"><i class="fas fa-plus" aria-hidden="true"></i> Ajouter une ligne</button>
            </div>
            @error('lignes')<p class="tf-error" role="alert">{{ $message }}</p>@enderror
            <div class="stk-lignes-tete" style="--stk-cols: minmax(220px, 4fr) minmax(90px, 1fr) minmax(70px, .8fr) minmax(120px, 1.4fr) minmax(110px, 1.2fr) 44px" aria-hidden="true">
                <span>Article</span><span>Quantité</span><span>Unité d’achat</span><span>Prix unitaire (FCFA)</span><span class="stk-qty">Total</span><span></span>
            </div>
            <div id="bon-lignes" data-stk-lignes="bon-modele" style="--stk-cols: minmax(220px, 4fr) minmax(90px, 1fr) minmax(70px, .8fr) minmax(120px, 1.4fr) minmax(110px, 1.2fr) 44px">
                @foreach ($lignes ?: $vide as $i => $l)
                    @include('admin.pages.stock.bons._ligne', ['i' => $i, 'l' => $l, 'erreurs' => $errors, 'noms' => $noms])
                @endforeach
            </div>
            <template id="bon-modele">
                @include('admin.pages.stock.bons._ligne', ['i' => '__I__', 'l' => ['quantite' => '1'], 'erreurs' => new \Illuminate\Support\MessageBag(), 'noms' => []])
            </template>
            <div class="stk-totaux mt-3" aria-live="polite">
                <div class="stk-total-bon"><span>Total du bon</span><span data-stk-total>0 FCFA</span></div>
                <p class="text-muted small mt-2">Aperçu : le serveur recalcule le total à l’enregistrement.</p>
            </div>
        </section>

        <div class="fact-bar">
            <a class="tf-btn btn-stroke" href="{{ $b->exists ? route('admin.stock.bons.show', $b) : route('admin.stock.bons.index') }}">Annuler</a>
            <button type="submit" class="tf-btn btn-primary">Enregistrer le brouillon</button>
        </div>
    </form>
@endsection

@push('post_scripts')
    <script src="{{ asset('backend/js/stock/stock.js') }}"></script>
@endpush
