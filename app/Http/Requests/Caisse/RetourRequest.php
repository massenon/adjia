<?php

namespace App\Http\Requests\Caisse;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RetourRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Autorisation : middleware permission:caisse-retour + VentePolicy::retourner.
    }

    public function rules(): array
    {
        return [
            'motif' => ['required', 'string', 'max:255'],
            'mode' => ['required', Rule::in(array_keys(\App\Services\Caisse\CaisseSettings::MODES))],
            'quantites' => ['nullable', 'array'],
            'quantites.*' => ['nullable', 'numeric', 'min:0'],
            'tout' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return ['motif.required' => 'Le motif du retour est obligatoire.', 'mode.in' => 'Mode de remboursement inconnu.', 'quantites.*.numeric' => 'Quantité invalide.'];
    }

    /** Quantités retournées par ligne de vente ; null = tout ce qui reste (case « retour total »). */
    public function quantites(): ?array
    {
        return $this->boolean('tout') ? null : ($this->input('quantites') ?? []);
    }
}
