@extends('admin.master')
@section('title', $title)
@php
    use App\Models\Stock\Article;
    use App\Support\Stock\Qty;
    $a = $article;
    $action = $a->exists ? route('admin.stock.articles.update', $a) : route('admin.stock.articles.store');
    $v = fn (string $champ, $defaut = '') => old($champ, $a->{$champ} ?? $defaut);
    $q = fn (string $champ) => Qty::format(old($champ, $a->{$champ} ?? '0'));
    $champErreur = fn (string $nom) => $errors->has($nom) ? 'aria-invalid="true" aria-describedby="' . $nom . '-e"' : '';
@endphp
@section('content')
    @include('admin.pages.stock._nav', ['titre' => $title, 'actif' => 'articles'])

    @if ($errors->any())
        <div class="adm-alert adm-alert--danger mb-30" role="alert"><i class="fas fa-circle-exclamation" aria-hidden="true"></i><span>Le formulaire contient des erreurs : corrigez les champs signalés.</span></div>
    @endif

    <form method="post" action="{{ $action }}" enctype="multipart/form-data" novalidate>
        @csrf
        @if ($a->exists) @method('PUT') @endif
        <div class="stk-grille-2 mb-30">
            <section class="adm-card" aria-labelledby="id-titre">
                <h2 class="adm-card__title" id="id-titre">Identification</h2>
                <div class="tf-field">
                    <label for="reference">Référence (SKU) *</label>
                    <input id="reference" name="reference" value="{{ $v('reference') }}" maxlength="60" required {!! $champErreur('reference') !!}>
                    @error('reference')<span class="tf-error" id="reference-e">{{ $message }}</span>@enderror
                    <span class="tf-hint">Unique. Lettres, chiffres et . _ / - (ex. ACR-3MM-BL).</span>
                </div>
                <div class="tf-field">
                    <label for="nom">Nom *</label>
                    <input id="nom" name="nom" value="{{ $v('nom') }}" maxlength="190" required {!! $champErreur('nom') !!}>
                    @error('nom')<span class="tf-error" id="nom-e">{{ $message }}</span>@enderror
                </div>
                <div class="tf-field">
                    <label for="type">Type *</label>
                    <select id="type" name="type" required {!! $champErreur('type') !!}>@foreach (Article::TYPES as $cle => $libelle)<option value="{{ $cle }}" @selected($v('type') === $cle)>{{ $libelle }}</option>@endforeach</select>
                    @error('type')<span class="tf-error" id="type-e">{{ $message }}</span>@enderror
                </div>
                <div class="tf-field">
                    <label for="categorie_id">Catégorie</label>
                    <select id="categorie_id" name="categorie_id"><option value="">Sans catégorie</option>@foreach ($categories as $c)<option value="{{ $c->id }}" @selected((string) $v('categorie_id') === (string) $c->id)>{{ $c->nom }}</option>@endforeach</select>
                    @error('categorie_id')<span class="tf-error">{{ $message }}</span>@enderror
                </div>
                <div class="tf-field">
                    <label for="image">Image (JPG, PNG ou WebP, 2 Mo max)</label>
                    <input id="image" type="file" name="image" accept="image/jpeg,image/png,image/webp" {!! $champErreur('image') !!}>
                    @error('image')<span class="tf-error" id="image-e">{{ $message }}</span>@enderror
                    @if ($a->image)<img class="stk-thumb mt-2" src="{{ asset('uploaded_files/stock/' . $a->image) }}" alt="Image actuelle de l’article">@endif
                </div>
                <div class="tf-field mb-0">
                    <label for="notes">Notes</label>
                    <textarea id="notes" name="notes" rows="3" maxlength="3000">{{ $v('notes') }}</textarea>
                </div>
            </section>

            <div class="d-grid gap-3 align-content-start">
                <section class="adm-card" aria-labelledby="unites-titre">
                    <h2 class="adm-card__title" id="unites-titre">Unités</h2>
                    <div class="tf-field">
                        <label for="unite_stock_id">Unité de stock *</label>
                        <select id="unite_stock_id" name="unite_stock_id" required {!! $champErreur('unite_stock_id') !!}>@foreach ($unites as $u)<option value="{{ $u->id }}" @selected((string) $v('unite_stock_id') === (string) $u->id)>{{ $u->libelle }} ({{ $u->symbole }})</option>@endforeach</select>
                        @error('unite_stock_id')<span class="tf-error" id="unite_stock_id-e">{{ $message }}</span>@enderror
                        <span class="tf-hint">Dans laquelle on compte le stock (ex. le mètre pour un ruban LED).</span>
                    </div>
                    <div class="tf-field">
                        <label for="unite_achat_id">Unité d’achat</label>
                        <select id="unite_achat_id" name="unite_achat_id"><option value="">Identique à l’unité de stock</option>@foreach ($unites as $u)<option value="{{ $u->id }}" @selected((string) $v('unite_achat_id') === (string) $u->id)>{{ $u->libelle }} ({{ $u->symbole }})</option>@endforeach</select>
                        @error('unite_achat_id')<span class="tf-error">{{ $message }}</span>@enderror
                    </div>
                    <div class="tf-field mb-0">
                        <label for="coefficient_achat">Coefficient de conversion</label>
                        <input id="coefficient_achat" name="coefficient_achat" inputmode="decimal" value="{{ $q('coefficient_achat') }}" {!! $champErreur('coefficient_achat') !!}>
                        @error('coefficient_achat')<span class="tf-error" id="coefficient_achat-e">{{ $message }}</span>@enderror
                        <span class="tf-hint">Combien d’unités de stock contient une unité d’achat (ex. un rouleau = 5 mètres : 5). Ignoré sans unité d’achat distincte.</span>
                    </div>
                </section>

                <section class="adm-card" aria-labelledby="seuils-titre">
                    <h2 class="adm-card__title" id="seuils-titre">Seuils d’alerte (en unité de stock)</h2>
                    @foreach ([['seuil_minimum', 'Seuil minimum', 'En dessous, l’article est en stock bas.'], ['point_commande', 'Point de commande', 'En dessous, il faut recommander.'], ['quantite_cible', 'Quantité cible', 'Niveau visé après réapprovisionnement.']] as [$champ, $libelle, $aide])
                        <div class="tf-field">
                            <label for="{{ $champ }}">{{ $libelle }}</label>
                            <input id="{{ $champ }}" name="{{ $champ }}" inputmode="decimal" value="{{ $q($champ) }}" {!! $champErreur($champ) !!}>
                            @error($champ)<span class="tf-error" id="{{ $champ }}-e">{{ $message }}</span>@enderror
                            <span class="tf-hint">{{ $aide }}</span>
                        </div>
                    @endforeach
                    <p class="tf-hint mb-0">Sans seuil ni point de commande, l’article n’est jamais signalé en alerte.</p>
                </section>

                <section class="adm-card" aria-labelledby="lien-titre">
                    <h2 class="adm-card__title" id="lien-titre">Produit fini du catalogue (facultatif)</h2>
                    <div class="tf-field">
                        <label for="produit_id">Produit lié</label>
                        <select id="produit_id" name="produit_id"><option value="">Aucun</option>@foreach ($produits as $p)<option value="{{ $p->id }}" @selected((string) $v('produit_id') === (string) $p->id)>{{ $p->fr_Product_Name ?: $p->en_Product_Name }}</option>@endforeach</select>
                        @error('produit_id')<span class="tf-error">{{ $message }}</span>@enderror
                    </div>
                    <div class="stk-cases">
                        <label><input type="checkbox" name="suivre_ventes" value="1" @checked((bool) $v('suivre_ventes', false))> Suivre le stock des ventes de ce produit</label>
                        <label><input type="checkbox" name="actif" value="1" @checked((bool) $v('actif', true))> Article actif</label>
                    </div>
                    <p class="tf-hint mt-2 mb-0">Par défaut, le suivi est désactivé : les produits fabriqués sur commande gardent leur stock fictif de 999 et les ventes ne touchent pas ce stock. Activé, chaque vente du produit sort du stock par le journal.</p>
                </section>
            </div>
        </div>

        <div class="fact-bar">
            <a class="tf-btn btn-stroke" href="{{ $a->exists ? route('admin.stock.articles.show', $a) : route('admin.stock.articles.index') }}">Annuler</a>
            <button type="submit" class="tf-btn btn-primary">{{ $a->exists ? 'Enregistrer les modifications' : 'Créer l’article' }}</button>
        </div>
    </form>
@endsection
