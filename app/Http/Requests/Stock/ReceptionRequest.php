<?php

namespace App\Http\Requests\Stock;

use Illuminate\Foundation\Http\FormRequest;

/** Réception (partielle ou totale) d'un bon de commande. */
class ReceptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Autorisation : middleware permission:achats-receive + BonCommandePolicy.
    }

    public function rules(): array
    {
        return [
            'emplacement_id' => ['required', 'integer', 'exists:stock_emplacements,id'],
            'jeton' => ['nullable', 'string', 'max:40', 'regex:/^[A-Za-z0-9-]+$/'],
            'quantites' => ['required', 'array', 'max:100'],
            'quantites.*' => ['nullable', 'regex:/^\d{1,11}([.,]\d{1,3})?$/'],
        ];
    }

    public function messages(): array
    {
        return [
            'emplacement_id.required' => 'Choisissez l’emplacement de réception.',
            'quantites.*.regex' => 'Quantité invalide : nombre positif, 3 décimales au plus.',
        ];
    }
}
