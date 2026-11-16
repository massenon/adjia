@php
    $v = fn ($k, $d = null) => old($k, $realisation->{$k} ?? $d);
    $type = $v('type', 'photo');
@endphp

<div class="row">
    <div class="col-lg-8">
        <div class="form-vertical__item bg-style mb-30">
            <div class="item-top mb-30"><h2>Présentation</h2></div>
            <div class="row">
                <div class="col-md-6 input__group mb-25">
                    <label for="type">Type <span aria-hidden="true">*</span></label>
                    <select id="type" name="type" required>
                        @foreach (\App\Models\Realisation::TYPES as $k => $l)<option value="{{ $k }}" @selected($type === $k)>{{ $l }}</option>@endforeach
                    </select>
                    @error('type')<p class="text-danger small" role="alert">{{ $message }}</p>@enderror
                </div>
                <div class="col-md-6 input__group mb-25">
                    <label for="categorie">Catégorie <span aria-hidden="true">*</span></label>
                    <select id="categorie" name="categorie" required>
                        @foreach (\App\Models\Realisation::CATEGORIES as $k => $l)<option value="{{ $k }}" @selected($v('categorie', 'enseignes') === $k)>{{ $l }}</option>@endforeach
                    </select>
                    @error('categorie')<p class="text-danger small" role="alert">{{ $message }}</p>@enderror
                </div>
            </div>
            <div class="input__group mb-25">
                <label for="titre">Titre <span aria-hidden="true">*</span></label>
                <input type="text" id="titre" name="titre" value="{{ $v('titre') }}" required maxlength="190" @error('titre') aria-invalid="true" aria-describedby="err-titre" @enderror>
                @error('titre')<p class="text-danger small" id="err-titre" role="alert">{{ $message }}</p>@enderror
            </div>
            <div class="input__group mb-25">
                <label for="slug">Adresse (slug)</label>
                <input type="text" id="slug" name="slug" value="{{ $v('slug') }}" maxlength="190" aria-describedby="aide-slug">
                <p class="small text-muted" id="aide-slug">Laissez vide pour la générer depuis le titre.</p>
                @error('slug')<p class="text-danger small" role="alert">{{ $message }}</p>@enderror
            </div>
            <div class="input__group mb-25">
                <label for="description">Description (légende et texte alternatif)</label>
                <textarea id="description" name="description" rows="3" maxlength="1500" aria-describedby="aide-desc">{{ $v('description') }}</textarea>
                <p class="small text-muted" id="aide-desc">Décrivez ce que l’on voit réellement : elle sert de légende, de texte alternatif et de description pour Google.</p>
                @error('description')<p class="text-danger small" role="alert">{{ $message }}</p>@enderror
            </div>
        </div>

        <div class="form-vertical__item bg-style mb-30">
            <div class="item-top mb-30"><h2>Témoignage client (facultatif)</h2></div>
            <p class="small text-muted">La carte n’affiche la citation et le nom que s’ils sont renseignés. N’y mettez que des propos réellement validés par le client.</p>
            <div class="input__group mb-25">
                <label for="citation">Citation</label>
                <textarea id="citation" name="citation" rows="3" maxlength="800">{{ $v('citation') }}</textarea>
                @error('citation')<p class="text-danger small" role="alert">{{ $message }}</p>@enderror
            </div>
            <div class="row">
                <div class="col-md-6 input__group mb-25">
                    <label for="client_nom">Nom du client</label>
                    <input type="text" id="client_nom" name="client_nom" value="{{ $v('client_nom') }}" maxlength="150">
                </div>
                <div class="col-md-6 input__group mb-25">
                    <label for="client_fonction">Fonction ou entreprise</label>
                    <input type="text" id="client_fonction" name="client_fonction" value="{{ $v('client_fonction') }}" maxlength="150">
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="form-vertical__item bg-style mb-30">
            <div class="item-top mb-30"><h2>Fichiers</h2></div>
            @if ($realisation->exists && $realisation->cheminImage())
                <p class="small text-muted mb-1">Aperçu actuel</p>
                <img src="{{ asset($realisation->cheminImage()) }}" alt="Aperçu : {{ $realisation->titre }}" title="{{ $realisation->titre }}" width="120" height="160" style="object-fit:cover;border-radius:6px" class="mb-3">
            @endif
            <div class="input__group mb-25">
                <label for="fichier">Photo (JPG, PNG, WebP, 8 Mo max) ou vidéo (MP4, WebM, 100 Mo max)</label>
                <input type="file" id="fichier" name="fichier" accept="image/jpeg,image/png,image/webp,video/mp4,video/webm" aria-describedby="aide-fichier">
                <p class="small text-muted" id="aide-fichier">{{ $realisation->exists ? 'Laissez vide pour conserver le fichier actuel.' : 'Obligatoire pour une photo.' }} Les vidéos .mov doivent d’abord être converties en MP4.</p>
                @error('fichier')<p class="text-danger small" role="alert">{{ $message }}</p>@enderror
            </div>
            <div class="input__group mb-25">
                <label for="fichier_url">Ou adresse https d’une vidéo MP4 hébergée ailleurs</label>
                <input type="url" id="fichier_url" name="fichier_url" value="{{ old('fichier_url', $realisation->estExterne() ? $realisation->fichier : '') }}" maxlength="500" placeholder="https://">
                @error('fichier_url')<p class="text-danger small" role="alert">{{ $message }}</p>@enderror
            </div>
            <div class="input__group mb-25">
                <label for="affiche">Affiche de la vidéo (image JPG, PNG, WebP, 4 Mo max)</label>
                <input type="file" id="affiche" name="affiche" accept="image/jpeg,image/png,image/webp">
                @error('affiche')<p class="text-danger small" role="alert">{{ $message }}</p>@enderror
                @if ($realisation->exists && $realisation->affiche)
                    <label class="small d-block mt-2"><input type="checkbox" name="supprimer_affiche" value="1"> Supprimer l’affiche actuelle</label>
                @endif
            </div>
        </div>

        <div class="form-vertical__item bg-style mb-30">
            <div class="item-top mb-30"><h2>Publication</h2></div>
            <div class="input__group mb-25">
                <label for="ordre">Ordre d’affichage</label>
                <input type="number" id="ordre" name="ordre" min="0" value="{{ $v('ordre', 0) }}">
                @error('ordre')<p class="text-danger small" role="alert">{{ $message }}</p>@enderror
            </div>
            <label class="d-block mb-25"><input type="checkbox" name="publie" value="1" @checked($v('publie', true))> Publiée sur le site</label>
            <button type="submit" class="btn btn-primary w-100">Enregistrer</button>
            <a href="{{ route('admin.realisations.index') }}" class="btn btn-outline-secondary w-100 mt-2">Annuler</a>
        </div>
    </div>
</div>
