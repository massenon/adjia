<?php

namespace App\Http\Requests\Facturation;

use App\Models\Facturation\Paiement;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PaiementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Autorisation : middleware permission + DocumentPolicy::pay dans le contrôleur.
    }

    public function rules(): array
    {
        return [
            'montant' => ['required', 'integer', 'min:1', 'max:9999999999'],
            'date_paiement' => ['required', 'date', 'before_or_equal:today'],
            'mode' => ['required', Rule::in(array_keys(Paiement::MODES))],
            'reference' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'montant.required' => 'Indiquez le montant encaissé.',
            'montant.integer' => 'Le montant est un nombre entier de FCFA, sans décimales.',
            'montant.min' => 'Le montant doit être supérieur à zéro.',
            'date_paiement.before_or_equal' => 'La date du paiement ne peut pas être dans le futur.',
            'mode.required' => 'Choisissez le mode de paiement.',
        ];
    }
}
