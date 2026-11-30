@extends('admin.master', ['menu' => 'comptabilite', 'submenu' => 'compta-parametres'])
@section('title', $title)
@section('content')
    @include('admin.pages.compta._nav', ['titre' => $title, 'actif' => 'parametres'])

    <p class="cpt-mention" role="note">Les comptes proposés par défaut sont des hypothèses de travail tirées du plan SYSCOHADA fourni : faites-les valider par votre expert-comptable avant de vous en servir pour une déclaration.</p>

    <form method="post" action="{{ route('admin.compta.parametres.update') }}" novalidate>
        @csrf @method('PUT')
        <div class="adm-grid">
            <section class="adm-card adm-col-8" aria-labelledby="map-titre">
                <h2 class="adm-card__title" id="map-titre">Correspondance des comptes</h2>
                <p class="tf-hint">Chaque événement de gestion (facture pro forma, règlement, réception d’achat…) utilise le compte indiqué ici. Un champ laissé vide n’est jamais deviné : l’écriture reste en brouillon avec un message.</p>
                @foreach ($definition as $groupe => $cles)
                    <fieldset class="mb-4">
                        <legend class="h6">{{ $groupe }}</legend>
                        @foreach ($cles as $cle => [$libelle])
                            @php $champ = str_replace('.', '__', $cle); $code = old('mapping.' . $champ, $valeurs[$cle] ?? ''); @endphp
                            <div class="tf-field">
                                <label for="m-{{ $champ }}">{{ $libelle }}</label>
                                <input id="m-{{ $champ }}" name="mapping[{{ $champ }}]" value="{{ $code }}" inputmode="numeric" list="m-liste" autocomplete="off" data-recherche="{{ route('admin.compta.recherche.comptes') }}" @error('mapping.' . $champ) aria-invalid="true" aria-describedby="m-{{ $champ }}-e" @enderror>
                                @error('mapping.' . $champ)<span class="tf-error" id="m-{{ $champ }}-e">{{ $message }}</span>@enderror
                                @if ($code !== '' && isset($existants[$code]))<span class="tf-hint">{{ $existants[$code] }}</span>@elseif ($code !== '' && ! $errors->has('mapping.' . $champ))<span class="tf-error">Ce compte n’existe pas dans le plan : l’écriture restera en brouillon.</span>@endif
                            </div>
                        @endforeach
                    </fieldset>
                @endforeach
                <datalist id="m-liste"></datalist>
            </section>

            <div class="adm-col-4">
                <section class="adm-card mb-3" aria-labelledby="jr-titre">
                    <h2 class="adm-card__title" id="jr-titre">Journaux</h2>
                    @foreach ($journaux as $j)
                        <div class="tf-field">
                            <label for="j-{{ $j->id }}"><span class="cpt-code">{{ $j->code }}</span> ({{ $j->type }})</label>
                            <input id="j-{{ $j->id }}" name="journaux[{{ $j->id }}][libelle]" value="{{ old('journaux.' . $j->id . '.libelle', $j->libelle) }}" maxlength="80" required>
                            <label class="d-flex gap-2 align-items-center mt-1"><input type="checkbox" name="journaux[{{ $j->id }}][actif]" value="1" @checked(old('journaux.' . $j->id . '.actif', $j->actif))> Actif</label>
                        </div>
                    @endforeach
                    <h3 class="h6 mt-3">Ajouter un journal</h3>
                    <div class="tf-field"><label for="nj-code">Code (2 à 6 lettres)</label><input id="nj-code" name="nouveau_journal[code]" value="{{ old('nouveau_journal.code') }}" maxlength="6" style="text-transform:uppercase">@error('nouveau_journal.code')<span class="tf-error">{{ $message }}</span>@enderror</div>
                    <div class="tf-field"><label for="nj-libelle">Libellé</label><input id="nj-libelle" name="nouveau_journal[libelle]" value="{{ old('nouveau_journal.libelle') }}" maxlength="80">@error('nouveau_journal.libelle')<span class="tf-error">{{ $message }}</span>@enderror</div>
                    <div class="tf-field mb-0"><label for="nj-type">Type</label>
                        <select id="nj-type" name="nouveau_journal[type]">@foreach (['od' => 'Opérations diverses', 'vente' => 'Ventes', 'achat' => 'Achats', 'banque' => 'Banque', 'caisse' => 'Caisse', 'mobile_money' => 'Mobile Money'] as $v => $l)<option value="{{ $v }}" @selected(old('nouveau_journal.type') === $v)>{{ $l }}</option>@endforeach</select>@error('nouveau_journal.type')<span class="tf-error">{{ $message }}</span>@enderror</div>
                </section>
                <section class="adm-card" aria-labelledby="fm-titre">
                    <h2 class="adm-card__title" id="fm-titre">Format des numéros</h2>
                    <div class="tf-field mb-0"><label for="longueur">Chiffres du numéro d’ordre</label>
                        <input id="longueur" name="longueur_sequence" inputmode="numeric" value="{{ old('longueur_sequence', $longueur) }}" required @error('longueur_sequence') aria-invalid="true" aria-describedby="long-e" @enderror>
                        @error('longueur_sequence')<span class="tf-error" id="long-e">{{ $message }}</span>@enderror
                        <span class="tf-hint">Entre 3 et 8. Exemple avec 4 chiffres : VE-{{ now()->format('Y') }}-0001. S’applique aux prochaines écritures ; la séquence est sans trou, par journal et par exercice.</span></div>
                </section>
            </div>
        </div>
        <div class="cpt-bar"><span class="text-muted">Les écritures déjà générées ne changent pas.</span><button type="submit" class="tf-btn btn-primary">Enregistrer les paramètres</button></div>
    </form>
@endsection

@push('post_scripts')
    <script src="{{ asset('backend/js/compta/compta.js') }}"></script>
@endpush
