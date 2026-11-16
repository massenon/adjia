<?php

namespace App\Http\Requests\Compta;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReglementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Autorisation : middleware permission:compta-saisir.
    }

    public function rules(): array
    {
        return [
            'fournisseur_id' => ['required', 'integer', 'exists:stock_fournisseurs,id'],
            'montant' => ['required', 'integer', 'min:1', 'max:9999999999'],
            'date_reglement' => ['required', 'date', 'before_or_equal:today'],
            'mode' => ['required', Rule::in(['especes', 'mobile_money', 'virement', 'carte', 'cheque'])],
            'reference' => ['nullable', 'string', 'max:120'],
        ];
    }

    public function messages(): array
    {
        return [
            'fournisseur_id.required' => 'Choisissez le fournisseur réglé.',
            'montant.required' => 'Indiquez le montant réglé.',
            'montant.integer' => 'Le montant est un nombre entier de FCFA, sans décimales.',
            'date_reglement.before_or_equal' => 'La date du règlement ne peut pas être dans le futur.',
            'mode.required' => 'Choisissez le mode de règlement.',
        ];
    }
}
