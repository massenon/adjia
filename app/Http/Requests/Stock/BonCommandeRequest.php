<?php

namespace App\Http\Requests\Stock;

use Illuminate\Foundation\Http\FormRequest;

/** Brouillon de bon de commande : les totaux ne viennent jamais du navigateur, ils sont recalculés par le service. */
class BonCommandeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Autorisation : middleware permission + BonCommandePolicy dans le contrôleur.
    }

    public function rules(): array
    {
        return [
            'fournisseur_id' => ['required', 'integer', 'exists:stock_fournisseurs,id'],
            'emplacement_id' => ['nullable', 'integer', 'exists:stock_emplacements,id'],
            'date_livraison_prevue' => ['nullable', 'date'],
            'tva_taux' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'conditions' => ['nullable', 'string', 'max:3000'],
            'notes' => ['nullable', 'string', 'max:3000'],
            'lignes' => ['required', 'array', 'min:1', 'max:100'],
            'lignes.*.article_id' => ['required', 'integer', 'distinct', 'exists:stock_articles,id'],
            'lignes.*.quantite' => ['required', 'regex:/^\d{1,11}([.,]\d{1,3})?$/'],
            'lignes.*.prix_unitaire' => ['required', 'integer', 'min:0', 'max:999999999'],
        ];
    }

    public function messages(): array
    {
        return [
            'fournisseur_id.required' => 'Choisissez un fournisseur.',
            'lignes.required' => 'Ajoutez au moins une ligne.',
            'lignes.min' => 'Ajoutez au moins une ligne.',
            'lignes.*.article_id.required' => 'Choisissez l’article de chaque ligne.',
            'lignes.*.article_id.distinct' => 'Un article ne peut figurer qu’une fois sur le bon.',
            'lignes.*.quantite.required' => 'La quantité de chaque ligne est obligatoire.',
            'lignes.*.quantite.regex' => 'Quantité invalide : nombre positif, 3 décimales au plus.',
            'lignes.*.prix_unitaire.required' => 'Le prix de chaque ligne est obligatoire.',
            'lignes.*.prix_unitaire.integer' => 'Le prix est un nombre entier de FCFA, sans décimales.',
        ];
    }

    public function entete(): array
    {
        return $this->safe()->only(['fournisseur_id', 'emplacement_id', 'date_livraison_prevue', 'tva_taux', 'conditions', 'notes']);
    }

    /** @return array<int, array{article_id: int, quantite: string, prix_unitaire: int}> */
    public function lignes(): array
    {
        return array_values($this->validated()['lignes']);
    }

    protected function withValidator($validateur): void
    {
        $validateur->after(function ($v) {
            foreach ((array) $this->input('lignes') as $i => $ligne) {
                if (isset($ligne['quantite']) && (float) str_replace(',', '.', (string) $ligne['quantite']) <= 0) {
                    $v->errors()->add("lignes.$i.quantite", 'La quantité doit être supérieure à zéro.');
                }
            }
        });
    }
}
