@extends('admin.master')
@section('title', $title)
@section('content')
    @include('admin.pages.stock._nav', ['titre' => $title, 'actif' => 'ordres'])

    @if ($errors->any())<div class="adm-alert adm-alert--danger mb-30" role="alert"><i class="fas fa-circle-exclamation" aria-hidden="true"></i><span>Le formulaire contient des erreurs : corrigez les champs signalés.</span></div>@endif

    <form method="post" action="{{ route('admin.stock.ordres.store') }}" novalidate>
        @csrf
        <div class="stk-grille-2 mb-30">
            <section class="adm-card" aria-labelledby="prod-titre">
                <h2 class="adm-card__title" id="prod-titre">Que fabriquer ?</h2>
                <div class="tf-field">
                    <label for="article_id">Produit fini *</label>
                    <select id="article_id" name="article_id" required @error('article_id') aria-invalid="true" aria-describedby="article_id-e" @enderror>
                        <option value="">Choisir un produit avec nomenclature</option>
                        @foreach ($articles as $a)<option value="{{ $a->id }}" @selected((string) old('article_id') === (string) $a->id)>{{ $a->nom }} ({{ $a->reference }})</option>@endforeach
                    </select>
                    @error('article_id')<span class="tf-error" id="article_id-e">{{ $message }}</span>@enderror
                </div>
                <div class="tf-field">
                    <label for="quantite">Quantité à fabriquer *</label>
                    <input id="quantite" name="quantite" inputmode="decimal" value="{{ old('quantite', '1') }}" required @error('quantite') aria-invalid="true" aria-describedby="quantite-e" @enderror>
                    @error('quantite')<span class="tf-error" id="quantite-e">{{ $message }}</span>@enderror
                </div>
                <div class="tf-field">
                    <label for="emplacement_id">Prendre les matières dans *</label>
                    <select id="emplacement_id" name="emplacement_id" required>@foreach ($emplacements as $e)<option value="{{ $e->id }}" @selected((int) old('emplacement_id', $e->par_defaut ? $e->id : 0) === $e->id)>{{ $e->nom }}</option>@endforeach</select>
                    @error('emplacement_id')<span class="tf-error">{{ $message }}</span>@enderror
                </div>
                <div class="tf-field mb-0"><label for="date_prevue">Date prévue</label><input id="date_prevue" type="date" name="date_prevue" value="{{ old('date_prevue') }}"></div>
            </section>
            <section class="adm-card" aria-labelledby="src-titre">
                <h2 class="adm-card__title" id="src-titre">Origine (facultatif)</h2>
                <div class="tf-field">
                    <label for="commande_id">Commande de la boutique</label>
                    <select id="commande_id" name="commande_id"><option value="">Aucune</option>@foreach ($commandes as $c)<option value="{{ $c->id }}" @selected((string) old('commande_id') === (string) $c->id)>n° {{ $c->Order_Number ?: $c->id }} · {{ $c->created_at?->format('d/m/Y') }}</option>@endforeach</select>
                </div>
                <div class="tf-field">
                    <label for="document_id">Devis</label>
                    <select id="document_id" name="document_id"><option value="">Aucun</option>@foreach ($devis as $d)<option value="{{ $d->id }}" @selected((string) old('document_id') === (string) $d->id)>{{ $d->numero }} · {{ $d->client_nom }}</option>@endforeach</select>
                </div>
                <div class="tf-field mb-0"><label for="notes">Notes</label><input id="notes" name="notes" value="{{ old('notes') }}" maxlength="255"></div>
            </section>
        </div>
        <div class="fact-bar">
            <a class="tf-btn btn-stroke" href="{{ route('admin.stock.ordres.index') }}">Annuler</a>
            <button type="submit" class="tf-btn btn-primary">Créer le brouillon</button>
        </div>
    </form>
@endsection
