@extends('admin.master', ['menu' => 'comptabilite', 'submenu' => 'compta-saisie'])
@section('title', $title)
@php
    $date = old('date_ecriture', $ecriture->date_ecriture?->format('Y-m-d') ?? today()->format('Y-m-d'));
    $journalChoisi = (string) old('journal_id', $ecriture->journal_id ?? $journaux->firstWhere('code', 'OD')?->id);
    $action = $ecriture->exists ? route('admin.compta.ecritures.update', $ecriture) : route('admin.compta.ecritures.store');
    $ligneVide = ['compte' => '', 'libelle' => '', 'debit' => null, 'credit' => null, 'tiers_id' => null, 'tiers_nom' => null];
@endphp
@section('content')
    @include('admin.pages.compta._nav', ['titre' => $title, 'actif' => 'ecritures'])

    @if ($ecriture->exists && $ecriture->message)
        <p class="cpt-mention" role="note">À traiter : {{ $ecriture->message }}</p>
    @endif

    <form method="post" action="{{ $action }}" id="form-ecriture" novalidate>
        @csrf
        @if ($ecriture->exists)@method('PUT')@endif
        <div class="adm-grid">
            <section class="adm-card adm-col-12" aria-labelledby="ent-titre">
                <h2 class="adm-card__title" id="ent-titre">En-tête</h2>
                <div class="cpt-filtres mb-0">
                    <div class="tf-field"><label for="journal_id">Journal *</label>
                        <select id="journal_id" name="journal_id" required @error('journal_id') aria-invalid="true" aria-describedby="journal-e" @enderror>
                            @foreach ($journaux as $j)<option value="{{ $j->id }}" {{ $journalChoisi === (string) $j->id ? 'selected' : '' }}>{{ $j->code }} - {{ $j->libelle }}</option>@endforeach
                        </select>
                        @error('journal_id')<span class="tf-error" id="journal-e">{{ $message }}</span>@enderror
                    </div>
                    <div class="tf-field"><label for="date_ecriture">Date *</label>
                        <input id="date_ecriture" type="date" name="date_ecriture" value="{{ $date }}" required @error('date_ecriture') aria-invalid="true" aria-describedby="date-e" @enderror>
                        @error('date_ecriture')<span class="tf-error" id="date-e">{{ $message }}</span>@enderror
                    </div>
                    <div class="tf-field"><label for="piece">Pièce (référence)</label><input id="piece" name="piece" value="{{ old('piece', $ecriture->piece) }}" maxlength="80"></div>
                    <div class="tf-field grow"><label for="libelle">Libellé de l’écriture *</label>
                        <input id="libelle" name="libelle" value="{{ old('libelle', $ecriture->libelle) }}" maxlength="255" required @error('libelle') aria-invalid="true" aria-describedby="libelle-e" @enderror>
                        @error('libelle')<span class="tf-error" id="libelle-e">{{ $message }}</span>@enderror
                    </div>
                </div>
            </section>

            <section class="adm-card adm-col-12" aria-labelledby="lignes-titre">
                <h2 class="adm-card__title" id="lignes-titre">Lignes de l’écriture</h2>
                @error('lignes')<p class="tf-error" role="alert">{{ $message }}</p>@enderror
                <div class="cpt-ligne-tete" aria-hidden="true"><span>Compte</span><span>Libellé de la ligne</span><span>Tiers (clients, fournisseurs)</span><span class="cpt-num">Débit</span><span class="cpt-num">Crédit</span><span></span></div>
                <div id="cpt-lignes" data-url-tiers="{{ route('admin.compta.recherche.tiers') }}">
                    @foreach ($lignes as $i => $l)
                        @include('admin.pages.compta.ecritures._ligne', ['i' => $i, 'l' => $l + $ligneVide])
                    @endforeach
                </div>
                <template id="cpt-ligne-modele">@include('admin.pages.compta.ecritures._ligne', ['i' => '__I__', 'l' => $ligneVide])</template>
                <datalist id="cpt-liste-comptes"></datalist>
                <datalist id="cpt-liste-client"></datalist>
                <datalist id="cpt-liste-fournisseur"></datalist>

                <div class="cpt-actions mt-3">
                    <button type="button" class="tf-btn btn-stroke btn-sm" id="cpt-ajouter"><i class="fas fa-plus" aria-hidden="true"></i> Ajouter une ligne</button>
                    <button type="button" class="tf-btn btn-stroke btn-sm" id="cpt-reporter">Reporter l’écart sur une ligne</button>
                </div>
                <div class="cpt-equilibre" id="cpt-equilibre" data-etat="ko" role="status" aria-live="polite">
                    <span>Total débit : <strong id="cpt-total-debit">0</strong> FCFA</span>
                    <span>Total crédit : <strong id="cpt-total-credit">0</strong> FCFA</span>
                    <span>Écart : <strong id="cpt-ecart">0</strong> FCFA</span>
                    <span id="cpt-etat-texte"></span>
                </div>
            </section>
        </div>

        <div class="cpt-bar">
            <a class="tf-btn btn-stroke" href="{{ $ecriture->exists ? route('admin.compta.ecritures.show', $ecriture) : route('admin.compta.ecritures.index') }}">Annuler</a>
            <div class="cpt-actions">
                <button type="submit" name="action" value="brouillon" class="tf-btn btn-stroke">Enregistrer en brouillon</button>
                @can('compta-valider')
                    <button type="submit" name="action" value="valider" class="tf-btn btn-primary" data-valider>Enregistrer et valider</button>
                @endcan
            </div>
        </div>
    </form>
@endsection

@push('post_scripts')
    <script src="{{ asset('backend/js/compta/compta.js') }}"></script>
    <script src="{{ asset('backend/js/compta/saisie.js') }}"></script>
@endpush
