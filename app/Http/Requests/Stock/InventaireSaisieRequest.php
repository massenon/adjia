<?php

namespace App\Http\Requests\Stock;

use Illuminate\Foundation\Http\FormRequest;

/** Quantités comptées d'un inventaire (champ vide = non compté). */
class InventaireSaisieRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Autorisation : middleware permission:stock-inventory + InventairePolicy.
    }

    public function rules(): array
    {
        return [
            'lignes' => ['required', 'array', 'max:2000'],
            'lignes.*.comptee' => ['nullable', 'regex:/^\d{1,11}([.,]\d{1,3})?$/'],
            'lignes.*.motif' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return ['lignes.*.comptee.regex' => 'Quantité comptée invalide : nombre positif, 3 décimales au plus.'];
    }
}
