@extends('admin.master')
@section('title', $title)
@php
    $f = $fournisseur;
    $action = $f->exists ? route('admin.stock.fournisseurs.update', $f) : route('admin.stock.fournisseurs.store');
    $v = fn (string $champ, $defaut = '') => old($champ, $f->{$champ} ?? $defaut);
    $champs = [
        ['raison_sociale', 'Raison sociale *', 190, 'text', true], ['contact', 'Personne à contacter', 150, 'text', false],
        ['telephone', 'Téléphone', 40, 'tel', false], ['whatsapp', 'WhatsApp', 40, 'tel', false], ['email', 'E-mail', 191, 'email', false],
        ['adresse', 'Adresse', 255, 'text', false], ['ville', 'Ville', 120, 'text', false], ['pays', 'Pays', 120, 'text', false],
    ];
@endphp
@section('content')
    @include('admin.pages.stock._nav', ['titre' => $title, 'actif' => 'fournisseurs'])

    @if ($errors->any())<div class="adm-alert adm-alert--danger mb-30" role="alert"><i class="fas fa-circle-exclamation" aria-hidden="true"></i><span>Le formulaire contient des erreurs : corrigez les champs signalés.</span></div>@endif

    <form method="post" action="{{ $action }}" novalidate>
        @csrf
        @if ($f->exists) @method('PUT') @endif
        <div class="stk-grille-2 mb-30">
            <section class="adm-card" aria-labelledby="coord-titre">
                <h2 class="adm-card__title" id="coord-titre">Coordonnées</h2>
                @foreach ($champs as [$nom, $libelle, $max, $type, $requis])
                    <div class="tf-field">
                        <label for="{{ $nom }}">{{ $libelle }}</label>
                        <input id="{{ $nom }}" type="{{ $type }}" name="{{ $nom }}" value="{{ $v($nom) }}" maxlength="{{ $max }}" @if ($requis) required @endif @error($nom) aria-invalid="true" aria-describedby="{{ $nom }}-e" @enderror>
                        @error($nom)<span class="tf-error" id="{{ $nom }}-e">{{ $message }}</span>@enderror
                    </div>
                @endforeach
            </section>
            <section class="adm-card" aria-labelledby="cond-titre">
                <h2 class="adm-card__title" id="cond-titre">Conditions</h2>
                @foreach ([['ifu', 'IFU (facultatif)', 40], ['rccm', 'RCCM (facultatif)', 60], ['conditions_paiement', 'Conditions de paiement', 255]] as [$nom, $libelle, $max])
                    <div class="tf-field"><label for="{{ $nom }}">{{ $libelle }}</label><input id="{{ $nom }}" name="{{ $nom }}" value="{{ $v($nom) }}" maxlength="{{ $max }}">@error($nom)<span class="tf-error">{{ $message }}</span>@enderror</div>
                @endforeach
                <div class="tf-field">
                    <label for="delai_moyen_jours">Délai moyen de livraison (jours)</label>
                    <input id="delai_moyen_jours" name="delai_moyen_jours" inputmode="numeric" value="{{ $v('delai_moyen_jours') }}" @error('delai_moyen_jours') aria-invalid="true" aria-describedby="delai-e" @enderror>
                    @error('delai_moyen_jours')<span class="tf-error" id="delai-e">{{ $message }}</span>@enderror
                </div>
                <div class="tf-field"><label for="notes">Notes</label><textarea id="notes" name="notes" rows="4" maxlength="3000">{{ $v('notes') }}</textarea></div>
                <div class="stk-cases"><label><input type="checkbox" name="actif" value="1" @checked((bool) $v('actif', true))> Fournisseur actif</label></div>
            </section>
        </div>
        <div class="fact-bar">
            <a class="tf-btn btn-stroke" href="{{ $f->exists ? route('admin.stock.fournisseurs.show', $f) : route('admin.stock.fournisseurs.index') }}">Annuler</a>
            <button type="submit" class="tf-btn btn-primary">{{ $f->exists ? 'Enregistrer les modifications' : 'Créer le fournisseur' }}</button>
        </div>
    </form>
@endsection
