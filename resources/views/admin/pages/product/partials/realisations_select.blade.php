{{-- Réalisations vidéo associées au produit : elles s'affichent dans la section « Nos réalisations » de la fiche. --}}
@php
    $liees = collect($selected ?? [])->map(fn ($id) => (int) $id)->all();
    $parCategorie = collect($realisationsDisponibles ?? [])->groupBy('categorie');
@endphp
<div class="input__group mb-25">
    <label for="realisations_associees">{{ __('Réalisations associées') }}</label>
    <input type="hidden" name="realisations_submitted" value="1">
    <select class="select2-multiple form-control tag_one" id="realisations_associees" name="realisations[]" multiple="multiple">
        @foreach ($parCategorie as $categorie => $items)
            <optgroup label="{{ \App\Models\Realisation::CATEGORIES[$categorie] ?? $categorie }}">
                @foreach ($items as $r)
                    <option value="{{ $r->id }}" {{ in_array($r->id, $liees, true) ? 'selected' : '' }}>{{ $r->titre }}</option>
                @endforeach
            </optgroup>
        @endforeach
    </select>
    <small class="text-muted">{{ __('Vidéos publiées de la page Nos réalisations, affichées sur la fiche de ce produit.') }}</small>
</div>
