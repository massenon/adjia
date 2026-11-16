<?php

namespace App\Http\Requests\Caisse;

use Illuminate\Foundation\Http\FormRequest;

class OuvrirSessionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Autorisation : middleware permission:caisse-vendre.
    }

    public function rules(): array
    {
        return [
            'point_vente_id' => ['required', 'integer', 'exists:caisse_points_vente,id'],
            'fond_caisse' => ['required', 'integer', 'min:0', 'max:99999999'],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return ['required' => 'Ce champ est obligatoire.', 'integer' => 'Saisissez un montant entier en FCFA.', 'min' => 'Le montant ne peut pas être négatif.', 'exists' => 'Point de vente inconnu.'];
    }
}
