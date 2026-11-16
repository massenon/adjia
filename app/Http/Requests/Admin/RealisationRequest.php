<?php

namespace App\Http\Requests\Admin;

use App\Models\Realisation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RealisationRequest extends FormRequest
{
    public function authorize()
    {
        return true; // protégé par les permissions de route (cms-create / cms-edit)
    }

    public function rules()
    {
        $id = optional($this->route('realisation'))->id;
        $video = $this->input('type') === 'video';

        return [
            'type' => ['required', Rule::in(array_keys(Realisation::TYPES))],
            'titre' => 'required|string|max:190',
            'slug' => ['nullable', 'string', 'max:190', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('realisations', 'slug')->ignore($id)],
            'description' => 'nullable|string|max:1500',
            'categorie' => ['required', Rule::in(array_keys(Realisation::CATEGORIES))],
            'client_nom' => 'nullable|string|max:150',
            'client_fonction' => 'nullable|string|max:150',
            'citation' => 'nullable|string|max:800',
            'ordre' => 'nullable|integer|min:0|max:99999',
            'publie' => 'nullable|boolean',
            // Type MIME réel détecté par le serveur (mimetypes), jamais celui déclaré par le navigateur.
            'fichier' => $video
                ? 'nullable|file|mimetypes:video/mp4,video/webm|max:102400'
                : 'nullable|file|mimetypes:image/jpeg,image/png,image/webp|max:8192',
            'fichier_url' => ['nullable', 'url', 'starts_with:https://', 'max:500'],
            'affiche' => 'nullable|file|mimetypes:image/jpeg,image/png,image/webp|max:4096',
            'supprimer_affiche' => 'nullable|boolean',
        ];
    }

    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            $realisation = $this->route('realisation');
            $aFichier = $this->hasFile('fichier') || ($realisation && $realisation->fichier && $realisation->type === $this->input('type'));
            $aUrl = $this->input('type') === 'video' && filled($this->input('fichier_url'));
            if (! $aFichier && ! $aUrl) {
                $validator->errors()->add('fichier', $this->input('type') === 'video'
                    ? 'Envoyez une vidéo (MP4 ou WebM) ou indiquez une adresse https.'
                    : 'Envoyez une photo (JPG, PNG ou WebP).');
            }
        });
    }

    public function attributes()
    {
        return [
            'titre' => 'titre', 'slug' => 'adresse (slug)', 'description' => 'description', 'categorie' => 'catégorie', 'type' => 'type',
            'client_nom' => 'nom du client', 'client_fonction' => 'fonction du client', 'citation' => 'citation', 'ordre' => 'ordre',
            'fichier' => 'fichier', 'fichier_url' => 'adresse de la vidéo', 'affiche' => 'affiche',
        ];
    }

    public function messages()
    {
        return [
            'required' => 'Le champ :attribute est obligatoire.',
            'max' => 'Le champ :attribute est trop long ou trop grand.',
            'integer' => 'Le champ :attribute doit être un nombre entier.',
            'min' => 'Le champ :attribute est trop petit.',
            'unique' => 'Cette adresse (slug) est déjà utilisée par une autre réalisation.',
            'slug.regex' => 'L’adresse ne doit contenir que des minuscules, des chiffres et des tirets.',
            'in' => 'La valeur choisie pour :attribute n’est pas valide.',
            'url' => 'L’adresse doit être une URL valide.',
            'starts_with' => 'L’adresse doit commencer par https://.',
            'fichier.mimetypes' => 'Le fichier n’a pas un format accepté (photo JPG, PNG, WebP ; vidéo MP4, WebM).',
            'affiche.mimetypes' => 'L’affiche doit être une image JPG, PNG ou WebP.',
            'file' => 'Le fichier n’a pas pu être envoyé (taille maximale du serveur dépassée ?).',
        ];
    }
}
