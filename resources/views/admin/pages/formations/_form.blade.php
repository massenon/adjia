@php
    $v = fn ($k, $d = null) => old($k, $formation->{$k} ?? $d);
    $sessionsForm = old('sessions', $formation->exists ? $formation->sessions->map(fn ($s) => ['date_debut' => $s->date_debut->toDateString(), 'places' => $s->places, 'statut' => $s->statut])->all() : []);
    $faqsForm = old('faqs', $formation->exists ? $formation->faqs->map(fn ($q) => ['question' => $q->question, 'reponse' => $q->reponse])->all() : []);
@endphp

<div class="row">
    <div class="col-lg-8">
        <div class="form-vertical__item bg-style mb-30">
            <div class="item-top mb-30"><h2>Présentation</h2></div>
            <div class="input__group mb-25">
                <label for="titre">Titre <span aria-hidden="true">*</span></label>
                <input type="text" id="titre" name="titre" value="{{ $v('titre') }}" required maxlength="190" @error('titre') aria-invalid="true" aria-describedby="err-titre" @enderror>
                @error('titre')<p class="text-danger small" id="err-titre" role="alert">{{ $message }}</p>@enderror
            </div>
            <div class="input__group mb-25">
                <label for="slug">Adresse (slug)</label>
                <input type="text" id="slug" name="slug" value="{{ $v('slug') }}" maxlength="190" aria-describedby="aide-slug @error('slug') err-slug @enderror">
                <p class="small text-muted" id="aide-slug">Laissez vide pour la générer depuis le titre. Exemple : decoupe-gravure-laser-co2</p>
                @error('slug')<p class="text-danger small" id="err-slug" role="alert">{{ $message }}</p>@enderror
            </div>
            <div class="input__group mb-25">
                <label for="resume">Résumé (affiché sur les cartes)</label>
                <textarea id="resume" name="resume" rows="3" maxlength="600">{{ $v('resume') }}</textarea>
                @error('resume')<p class="text-danger small" role="alert">{{ $message }}</p>@enderror
            </div>
            <div class="input__group mb-25">
                <label for="objectifs">Objectifs</label>
                <textarea id="objectifs" name="objectifs" rows="5" aria-describedby="aide-obj">{{ $v('objectifs') }}</textarea>
                <p class="small text-muted" id="aide-obj">Un objectif par ligne.</p>
            </div>
            <div class="row">
                <div class="col-md-6 input__group mb-25">
                    <label for="public_vise">Public visé</label>
                    <textarea id="public_vise" name="public_vise" rows="3">{{ $v('public_vise') }}</textarea>
                </div>
                <div class="col-md-6 input__group mb-25">
                    <label for="prerequis">Prérequis</label>
                    <textarea id="prerequis" name="prerequis" rows="3">{{ $v('prerequis') }}</textarea>
                </div>
            </div>
            <div class="input__group mb-25">
                <label for="programme">Programme détaillé</label>
                <textarea id="programme" name="programme" rows="7" aria-describedby="aide-prog">{{ $v('programme') }}</textarea>
                <p class="small text-muted" id="aide-prog">Un module ou un jour par ligne (ex. « Jour 1 : sécurité et préparation des fichiers »).</p>
            </div>
            <div class="input__group mb-25">
                <label for="bonus">Bonus offerts</label>
                <textarea id="bonus" name="bonus" rows="4" maxlength="2000" aria-describedby="aide-bonus">{{ $v('bonus') }}</textarea>
                <p class="small text-muted" id="aide-bonus">Un bonus par ligne (ex. « Formation marketing digital »).</p>
            </div>
            <div class="input__group mb-25">
                <label for="materiel_fourni">Matériel fourni</label>
                <textarea id="materiel_fourni" name="materiel_fourni" rows="4" aria-describedby="aide-mat">{{ $v('materiel_fourni') }}</textarea>
                <p class="small text-muted" id="aide-mat">Un élément par ligne.</p>
            </div>
        </div>

        <div class="form-vertical__item bg-style mb-30">
            <div class="item-top mb-30"><h2>Sessions (facultatif)</h2></div>
            <p class="small text-muted">Ajoutez uniquement des dates réellement programmées. Seules les sessions « ouvertes » et à venir sont proposées aux visiteurs.</p>
            <div id="sessions-rows">
                @foreach ($sessionsForm as $i => $s)
                    <div class="row g-2 align-items-end mb-2 js-row">
                        <div class="col-md-4"><label class="small" for="s-date-{{ $i }}">Date de début</label><input type="date" id="s-date-{{ $i }}" name="sessions[{{ $i }}][date_debut]" value="{{ $s['date_debut'] ?? '' }}"></div>
                        <div class="col-md-3"><label class="small" for="s-places-{{ $i }}">Places</label><input type="number" min="1" id="s-places-{{ $i }}" name="sessions[{{ $i }}][places]" value="{{ $s['places'] ?? '' }}"></div>
                        <div class="col-md-3"><label class="small" for="s-statut-{{ $i }}">Statut</label>
                            <select id="s-statut-{{ $i }}" name="sessions[{{ $i }}][statut]">@foreach (\App\Models\FormationSession::STATUTS as $k => $l)<option value="{{ $k }}" @selected(($s['statut'] ?? 'ouverte') === $k)>{{ $l }}</option>@endforeach</select></div>
                        <div class="col-md-2"><button type="button" class="btn btn-sm btn-outline-danger js-remove">Retirer</button></div>
                    </div>
                @endforeach
            </div>
            @error('sessions.*.date_debut')<p class="text-danger small" role="alert">{{ $message }}</p>@enderror
            <button type="button" class="btn btn-sm btn-outline-primary mt-2" id="add-session">Ajouter une session</button>
        </div>

        <div class="form-vertical__item bg-style mb-30">
            <div class="item-top mb-30"><h2>Questions fréquentes de cette formation</h2></div>
            <div id="faqs-rows">
                @foreach ($faqsForm as $i => $q)
                    <div class="mb-3 js-row border rounded p-2">
                        <label class="small" for="q-q-{{ $i }}">Question</label><input type="text" id="q-q-{{ $i }}" name="faqs[{{ $i }}][question]" value="{{ $q['question'] ?? '' }}" maxlength="255">
                        <label class="small mt-2" for="q-r-{{ $i }}">Réponse</label><textarea id="q-r-{{ $i }}" name="faqs[{{ $i }}][reponse]" rows="2" maxlength="2000">{{ $q['reponse'] ?? '' }}</textarea>
                        <button type="button" class="btn btn-sm btn-outline-danger mt-2 js-remove">Retirer</button>
                    </div>
                @endforeach
            </div>
            <button type="button" class="btn btn-sm btn-outline-primary" id="add-faq">Ajouter une question</button>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="form-vertical__item bg-style mb-30">
            <div class="item-top mb-30"><h2>Publication</h2></div>
            <div class="input__group mb-25">
                <input type="hidden" name="publie" value="0">
                <label><input type="checkbox" name="publie" value="1" @checked((bool) $v('publie')) style="width:auto"> Publiée sur le site</label>
            </div>
            <div class="input__group mb-25">
                <label for="ordre">Ordre d’affichage</label>
                <input type="number" min="0" id="ordre" name="ordre" value="{{ $v('ordre', 0) }}">
            </div>
            <button type="submit" class="btn btn-primary w-100">Enregistrer</button>
            <a href="{{ route('admin.formations.index') }}" class="btn btn-outline-secondary w-100 mt-2">Retour à la liste</a>
        </div>

        <div class="form-vertical__item bg-style mb-30">
            <div class="item-top mb-30"><h2>Informations pratiques</h2></div>
            <div class="input__group mb-25">
                <label for="niveau">Niveau</label>
                <select id="niveau" name="niveau">@foreach (\App\Models\Formation::NIVEAUX as $k => $l)<option value="{{ $k }}" @selected($v('niveau', 'initiation') === $k)>{{ $l }}</option>@endforeach</select>
            </div>
            <div class="input__group mb-25"><label for="duree_libelle">Durée affichée</label><input type="text" id="duree_libelle" name="duree_libelle" value="{{ $v('duree_libelle') }}" maxlength="60" aria-describedby="aide-dur"><p class="small text-muted" id="aide-dur">Ex. « 3 mois » ou « 2 semaines ». Si elle est vide, le site utilise les jours et heures ci-dessous.</p>@error('duree_libelle')<p class="text-danger small" role="alert">{{ $message }}</p>@enderror</div>
            <div class="row">
                <div class="col-6 input__group mb-25"><label for="duree_jours">Durée (jours)</label><input type="number" min="1" id="duree_jours" name="duree_jours" value="{{ $v('duree_jours') }}"></div>
                <div class="col-6 input__group mb-25"><label for="duree_heures">Durée (heures)</label><input type="number" min="1" id="duree_heures" name="duree_heures" value="{{ $v('duree_heures') }}"></div>
            </div>
            <div class="input__group mb-25"><label for="effectif_max">Effectif maximum</label><input type="number" min="1" id="effectif_max" name="effectif_max" value="{{ $v('effectif_max') }}"></div>
            <div class="input__group mb-25"><label for="lieu">Lieu</label><input type="text" id="lieu" name="lieu" value="{{ $v('lieu') }}" maxlength="190"></div>
            <div class="input__group mb-25"><label for="prix">Prix (FCFA, affiché sur le site ; vide ou 0 : « Sur demande »)</label><input type="number" min="0" id="prix" name="prix" value="{{ $v('prix') }}"></div>
            <div class="input__group mb-25"><label for="livrable">Livrable</label><input type="text" id="livrable" name="livrable" value="{{ $v('livrable') }}" maxlength="255" aria-describedby="aide-liv"><p class="small text-muted" id="aide-liv">Ex. attestation de fin de formation. Ne mentionnez pas de certification officielle.</p></div>
            @foreach (['duree_jours', 'duree_heures', 'effectif_max', 'prix', 'niveau'] as $k)
                @error($k)<p class="text-danger small" role="alert">{{ $message }}</p>@enderror
            @endforeach
        </div>

        <div class="form-vertical__item bg-style mb-30">
            <div class="item-top mb-30"><h2>Image</h2></div>
            @if ($formation->image)
                <img src="{{ asset('uploaded_files/formations/' . $formation->image) }}" alt="Image actuelle de la formation" class="img-fluid mb-2">
                <label class="small d-block mb-2"><input type="checkbox" name="supprimer_image" value="1" style="width:auto"> Supprimer l’image</label>
            @endif
            <div class="input__group mb-25">
                <label for="image">Nouvelle image</label>
                <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp" aria-describedby="aide-img">
                <p class="small text-muted" id="aide-img">JPG, PNG ou WebP, 2 Mo maximum. Redimensionnée automatiquement.</p>
                @error('image')<p class="text-danger small" role="alert">{{ $message }}</p>@enderror
            </div>
        </div>
    </div>
</div>

<template id="tpl-session">
    <div class="row g-2 align-items-end mb-2 js-row">
        <div class="col-md-4"><label class="small">Date de début</label><input type="date" name="sessions[__i__][date_debut]"></div>
        <div class="col-md-3"><label class="small">Places</label><input type="number" min="1" name="sessions[__i__][places]"></div>
        <div class="col-md-3"><label class="small">Statut</label><select name="sessions[__i__][statut]">@foreach (\App\Models\FormationSession::STATUTS as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
        <div class="col-md-2"><button type="button" class="btn btn-sm btn-outline-danger js-remove">Retirer</button></div>
    </div>
</template>
<template id="tpl-faq">
    <div class="mb-3 js-row border rounded p-2">
        <label class="small">Question</label><input type="text" name="faqs[__i__][question]" maxlength="255">
        <label class="small mt-2">Réponse</label><textarea name="faqs[__i__][reponse]" rows="2" maxlength="2000"></textarea>
        <button type="button" class="btn btn-sm btn-outline-danger mt-2 js-remove">Retirer</button>
    </div>
</template>
<script>
    (function () {
        var n = Date.now();
        function add(btn, tpl, box) {
            document.getElementById(btn).addEventListener('click', function () {
                var html = document.getElementById(tpl).innerHTML.replace(/__i__/g, ++n);
                var holder = document.createElement('div');
                holder.innerHTML = html;
                var row = holder.firstElementChild;
                document.getElementById(box).appendChild(row);
                var first = row.querySelector('input,textarea');
                if (first) { first.focus(); }
            });
        }
        add('add-session', 'tpl-session', 'sessions-rows');
        add('add-faq', 'tpl-faq', 'faqs-rows');
        document.addEventListener('click', function (e) {
            if (e.target.classList.contains('js-remove')) { e.target.closest('.js-row').remove(); }
        });
    }());
</script>
