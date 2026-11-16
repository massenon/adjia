<?php

namespace App\Http\Requests\Caisse;

use App\Models\Caisse\Mouvement;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MouvementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Autorisation : middleware permission:caisse-vendre + SessionPolicy::operer.
    }

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in(Mouvement::MANUELS)],
            'montant' => ['required', 'integer', 'min:1', 'max:999999999'],
            'motif' => ['required', 'string', 'max:255'],
            'justificatif' => ['nullable', 'string', 'max:190'],
            'fichier' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'type.in' => 'Type de mouvement inconnu.', 'montant.required' => 'Saisissez le montant.', 'montant.integer' => 'Saisissez un montant entier en FCFA.',
            'montant.min' => 'Le montant doit être supérieur à zéro.', 'motif.required' => 'Le motif est obligatoire.',
            'fichier.mimes' => 'Justificatif : JPG, PNG ou PDF.', 'fichier.max' => 'Justificatif : 2 Mo au maximum.',
        ];
    }
}
