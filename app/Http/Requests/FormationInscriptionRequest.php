<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FormationInscriptionRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    /** En cas d'erreur, on revient sur le formulaire (ancre #inscription). */
    protected function getRedirectUrl()
    {
        return route('formations.show', $this->route('formation')->slug) . '#inscription';
    }

    public function rules()
    {
        $formation = $this->route('formation');

        return [
            'nom' => 'required|string|max:120',
            'telephone' => ['required', 'string', 'max:40', 'regex:/^[0-9+().\s-]{8,}$/'],
            'email' => 'required|email|max:190',
            'session_id' => ['nullable', 'integer', Rule::exists('formation_sessions', 'id')->where(fn ($q) => $q
                ->where('formation_id', $formation->id)->where('statut', 'ouverte')->whereDate('date_debut', '>=', now()->toDateString()))],
            'message' => 'nullable|string|max:2000',
        ];
    }

    public function attributes()
    {
        return ['nom' => 'nom', 'telephone' => 'téléphone', 'email' => 'e-mail', 'session_id' => 'session', 'message' => 'message'];
    }

    public function messages()
    {
        return [
            'required' => 'Ce champ est obligatoire.',
            'email' => 'Veuillez saisir une adresse e-mail valide.',
            'max' => 'Ce champ est trop long.',
            'telephone.regex' => 'Veuillez saisir un numéro de téléphone valide (chiffres, espaces et + uniquement).',
            'session_id.exists' => 'Cette session n’est plus disponible.',
        ];
    }
}
