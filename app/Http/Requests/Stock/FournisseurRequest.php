<?php

namespace App\Http\Requests\Stock;

use Illuminate\Foundation\Http\FormRequest;

class FournisseurRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Autorisation : middleware permission:achats-*.
    }

    public function rules(): array
    {
        return [
            'raison_sociale' => ['required', 'string', 'max:190'],
            'contact' => ['nullable', 'string', 'max:150'],
            'telephone' => ['nullable', 'string', 'max:40'],
            'whatsapp' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:191'],
            'adresse' => ['nullable', 'string', 'max:255'],
            'ville' => ['nullable', 'string', 'max:120'],
            'pays' => ['nullable', 'string', 'max:120'],
            'ifu' => ['nullable', 'string', 'max:40'],
            'rccm' => ['nullable', 'string', 'max:60'],
            'conditions_paiement' => ['nullable', 'string', 'max:255'],
            'delai_moyen_jours' => ['nullable', 'integer', 'between:0,365'],
            'notes' => ['nullable', 'string', 'max:3000'],
            'actif' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return ['raison_sociale.required' => 'La raison sociale est obligatoire.', 'email.email' => 'Adresse e-mail invalide.'];
    }

    public function donnees(): array
    {
        return $this->safe()->except('actif') + ['actif' => $this->boolean('actif')];
    }
}
