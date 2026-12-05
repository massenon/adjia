<?php

namespace App\Http\Requests\Admin;

use App\Models\Formation;
use App\Models\FormationSession;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FormationRequest extends FormRequest
{
    public function authorize()
    {
        return true; // protégé par les permissions de route (cms-create / cms-edit)
    }

    public function rules()
    {
        $id = optional($this->route('formation'))->id;

        return [
            'titre' => 'required|string|max:190',
            'slug' => ['nullable', 'string', 'max:190', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('formations', 'slug')->ignore($id)],
            'resume' => 'nullable|string|max:600',
            'objectifs' => 'nullable|string|max:3000',
            'public_vise' => 'nullable|string|max:1000',
            'prerequis' => 'nullable|string|max:1000',
            'niveau' => ['required', Rule::in(array_keys(Formation::NIVEAUX))],
            'programme' => 'nullable|string|max:8000',
            'duree_jours' => 'nullable|integer|min:1|max:365',
            'duree_heures' => 'nullable|integer|min:1|max:2000',
            'duree_libelle' => 'nullable|string|max:60',
            'bonus' => 'nullable|string|max:2000',
            'effectif_max' => 'nullable|integer|min:1|max:500',
            'lieu' => 'nullable|string|max:190',
            'materiel_fourni' => 'nullable|string|max:2000',
            'livrable' => 'nullable|string|max:255',
            'prix' => 'nullable|integer|min:0|max:100000000',
            'ordre' => 'nullable|integer|min:0|max:9999',
            'publie' => 'nullable|boolean',
            'image' => 'nullable|file|mimes:jpg,jpeg,png,webp|mimetypes:image/jpeg,image/png,image/webp|max:2048',
            'supprimer_image' => 'nullable|boolean',
            'sessions' => 'nullable|array|max:30',
            'sessions.*.date_debut' => 'nullable|date',
            'sessions.*.places' => 'nullable|integer|min:1|max:500',
            'sessions.*.statut' => ['nullable', Rule::in(array_keys(FormationSession::STATUTS))],
            'faqs' => 'nullable|array|max:30',
            'faqs.*.question' => 'nullable|string|max:255',
            'faqs.*.reponse' => 'nullable|string|max:2000',
        ];
    }

    public function attributes()
    {
        return [
            'titre' => 'titre', 'slug' => 'adresse (slug)', 'resume' => 'résumé', 'niveau' => 'niveau', 'duree_jours' => 'durée (jours)',
            'duree_heures' => 'durée (heures)', 'effectif_max' => 'effectif maximum', 'prix' => 'prix', 'image' => 'image',
            'sessions.*.date_debut' => 'date de session', 'sessions.*.places' => 'places',
        ];
    }

    public function messages()
    {
        return [
            'required' => 'Le champ :attribute est obligatoire.',
            'max' => 'Le champ :attribute est trop long ou trop grand.',
            'integer' => 'Le champ :attribute doit être un nombre entier.',
            'min' => 'Le champ :attribute est trop petit.',
            'date' => 'Le champ :attribute doit être une date valide.',
            'unique' => 'Cette adresse (slug) est déjà utilisée par une autre formation.',
            'slug.regex' => 'L’adresse ne doit contenir que des minuscules, des chiffres et des tirets.',
            'image.mimes' => 'L’image doit être au format JPG, PNG ou WebP.',
            'image.mimetypes' => 'Le fichier envoyé n’est pas une image valide.',
            'in' => 'La valeur choisie pour :attribute n’est pas valide.',
        ];
    }
}
