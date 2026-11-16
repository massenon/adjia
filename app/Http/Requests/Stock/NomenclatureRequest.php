<?php

namespace App\Http\Requests\Stock;

use Illuminate\Foundation\Http\FormRequest;

class NomenclatureRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Autorisation : middleware permission:stock-bom.
    }

    public function rules(): array
    {
        return [
            'article_id' => ['required', 'integer', 'exists:stock_articles,id'],
            'nom' => ['required', 'string', 'max:190'],
            'notes' => ['nullable', 'string', 'max:3000'],
            'actif' => ['nullable', 'boolean'],
            'lignes' => ['required', 'array', 'min:1', 'max:100'],
            'lignes.*.composant_id' => ['required', 'integer', 'exists:stock_articles,id'],
            'lignes.*.quantite' => ['required', 'regex:/^\d{1,8}([.,]\d{1,3})?$/'],
            'lignes.*.perte_pct' => ['nullable', 'numeric', 'between:0,100'],
        ];
    }

    public function messages(): array
    {
        return [
            'nom.required' => 'Donnez un nom à la nomenclature.',
            'lignes.required' => 'Ajoutez au moins une matière.',
            'lignes.min' => 'Ajoutez au moins une matière.',
            'lignes.*.composant_id.required' => 'Choisissez la matière de chaque ligne.',
            'lignes.*.quantite.required' => 'La quantité de chaque ligne est obligatoire.',
            'lignes.*.quantite.regex' => 'Quantité invalide : nombre positif, 3 décimales au plus.',
            'lignes.*.perte_pct.between' => 'La perte est un pourcentage entre 0 et 100.',
        ];
    }

    /** @return array<int, array{composant_id: int, quantite: string, perte_pct: string}> */
    public function lignes(): array
    {
        return array_values(array_map(fn ($l) => [
            'composant_id' => (int) $l['composant_id'], 'quantite' => $l['quantite'], 'perte_pct' => (string) ($l['perte_pct'] ?? '') ?: '0',
        ], $this->validated()['lignes']));
    }
}
