<?php

namespace App\Http\Requests\Stock;

use Illuminate\Foundation\Http\FormRequest;

class ReglagesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Autorisation : middleware permission:stock-settings.
    }

    public function rules(): array
    {
        return [
            'alerte_destinataire' => ['nullable', 'email', 'max:191'],
            'autoriser_negatif' => ['nullable', 'boolean'],
            'prefixe_bc' => ['required', 'string', 'max:8', 'regex:/^[A-Za-z0-9]+$/'],
            'prefixe_of' => ['required', 'string', 'max:8', 'regex:/^[A-Za-z0-9]+$/'],
            'conditions_bc' => ['nullable', 'string', 'max:3000'],
        ];
    }

    public function messages(): array
    {
        return ['alerte_destinataire.email' => 'Adresse e-mail invalide.', 'prefixe_bc.regex' => 'Lettres et chiffres uniquement.', 'prefixe_of.regex' => 'Lettres et chiffres uniquement.'];
    }

    public function valeurs(): array
    {
        return $this->safe()->except('autoriser_negatif') + ['autoriser_negatif' => $this->boolean('autoriser_negatif') ? '1' : '0'];
    }
}
