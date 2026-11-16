@extends('admin.master')
@section('title', $title)
@php
    $n = $nomenclature;
    $action = $n->exists ? route('admin.stock.nomenclatures.update', $n) : route('admin.stock.nomenclatures.store');
    $v = fn (string $champ, $defaut = '') => old($champ, $n->{$champ} ?? $defaut);
    $cols = 'minmax(240px, 5fr) minmax(110px, 1.4fr) minmax(90px, 1fr) 44px';
@endphp
@section('content')
    @include('admin.pages.stock._nav', ['titre' => $title, 'actif' => 'nomenclatures'])

    @if ($errors->any())<div class="adm-alert adm-alert--danger mb-30" role="alert"><i class="fas fa-circle-exclamation" aria-hidden="true"></i><span>Le formulaire contient des erreurs : corrigez les champs signalés.</span></div>@endif

    <form method="post" action="{{ $action }}" novalidate>
        @csrf
        @if ($n->exists) @method('PUT') @endif

        <section class="adm-card mb-30" aria-labelledby="gen-titre">
            <h2 class="adm-card__title" id="gen-titre">Produit fini</h2>
            @if ($articleFini)
                <input type="hidden" name="article_id" value="{{ $articleFini->id }}">
                <p><strong>{{ $articleFini->nom }}</strong> ({{ $articleFini->reference }})</p>
            @else
                <div class="tf-field">
                    <label for="article_id">Produit fini *</label>
                    <select id="article_id" name="article_id" required @error('article_id') aria-invalid="true" aria-describedby="article_id-e" @enderror>
                        <option value="">Choisir un article de type « Produit fini »</option>
                        @foreach ($articles as $a)<option value="{{ $a->id }}" @selected((string) old('article_id') === (string) $a->id)>{{ $a->nom }} ({{ $a->reference }})</option>@endforeach
                    </select>
                    @error('article_id')<span class="tf-error" id="article_id-e">{{ $message }}</span>@enderror
                </div>
            @endif
            <div class="stk-grille-2">
                <div class="tf-field"><label for="nom">Nom de la nomenclature *</label><input id="nom" name="nom" value="{{ $v('nom') }}" maxlength="190" required @error('nom') aria-invalid="true" aria-describedby="nom-e" @enderror>@error('nom')<span class="tf-error" id="nom-e">{{ $message }}</span>@enderror</div>
                <div class="tf-field"><label for="notes">Notes</label><input id="notes" name="notes" value="{{ $v('notes') }}" maxlength="3000"></div>
            </div>
            <div class="stk-cases"><label><input type="checkbox" name="actif" value="1" @checked((bool) $v('actif', true))> Nomenclature active (utilisable pour un ordre de fabrication)</label></div>
        </section>

        <section class="adm-card mb-30" aria-labelledby="lignes-titre">
            <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
                <h2 class="adm-card__title mb-0" id="lignes-titre">Matières pour 1 unité fabriquée</h2>
                <button type="button" class="tf-btn btn-stroke btn-sm" data-stk-ajouter="nomenclature-modele"><i class="fas fa-plus" aria-hidden="true"></i> Ajouter une matière</button>
            </div>
            @error('lignes')<p class="tf-error" role="alert">{{ $message }}</p>@enderror
            <div class="stk-lignes-tete" style="--stk-cols: {{ $cols }}" aria-hidden="true"><span>Matière</span><span>Quantité par unité</span><span>Perte (%)</span><span></span></div>
            <div data-stk-lignes="nomenclature-modele" style="--stk-cols: {{ $cols }}">
                @foreach ($lignes ?: [['quantite' => '', 'perte_pct' => '0']] as $i => $l)
                    @include('admin.pages.stock.nomenclatures._ligne', ['i' => $i, 'l' => $l, 'erreurs' => $errors, 'noms' => $noms])
                @endforeach
            </div>
            <template id="nomenclature-modele">
                @include('admin.pages.stock.nomenclatures._ligne', ['i' => '__I__', 'l' => ['quantite' => '', 'perte_pct' => '0'], 'erreurs' => new \Illuminate\Support\MessageBag(), 'noms' => []])
            </template>
            <p class="tf-hint mt-3 mb-0">La quantité est exprimée dans l’unité de stock de la matière. La perte (chutes, casse) s’ajoute à la quantité : 0,25 avec 10 % de perte consomme 0,275 par unité fabriquée.</p>
        </section>

        <div class="fact-bar">
            <a class="tf-btn btn-stroke" href="{{ route('admin.stock.nomenclatures.index') }}">Annuler</a>
            <button type="submit" class="tf-btn btn-primary">Enregistrer la nomenclature</button>
        </div>
    </form>
@endsection

@push('post_scripts')
    <script src="{{ asset('backend/js/stock/stock.js') }}"></script>
@endpush
