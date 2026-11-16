<?php

namespace App\Http\Requests\Stock;

use Illuminate\Foundation\Http\FormRequest;

/** Ouverture d'une session d'inventaire. */
class InventaireRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Autorisation : middleware permission:stock-inventory.
    }

    public function rules(): array
    {
        return [
            'emplacement_id' => ['required', 'integer', 'exists:stock_emplacements,id'],
            'date_inventaire' => ['required', 'date', 'before_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return ['date_inventaire.before_or_equal' => 'La date d’inventaire ne peut pas être dans le futur.', 'emplacement_id.required' => 'Choisissez l’emplacement à compter.'];
    }
}
