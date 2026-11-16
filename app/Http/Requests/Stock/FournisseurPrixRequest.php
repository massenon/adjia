<?php

namespace App\Http\Requests\Stock;

use App\Support\Stock\Qty;
use Illuminate\Foundation\Http\FormRequest;

/** Prix d'achat d'un article chez un fournisseur (par unité d'achat, FCFA entiers). */
class FournisseurPrixRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Autorisation : middleware permission:achats-edit.
    }

    public function rules(): array
    {
        return [
            'article_id' => ['required', 'integer', 'exists:stock_articles,id'],
            'fournisseur_id' => ['required', 'integer', 'exists:stock_fournisseurs,id'],
            'reference_fournisseur' => ['nullable', 'string', 'max:80'],
            'prix_unitaire' => ['required', 'integer', 'min:0', 'max:999999999'],
            'quantite_minimale' => ['nullable', 'regex:/^\d{1,11}([.,]\d{1,3})?$/'],
            'delai_jours' => ['nullable', 'integer', 'between:0,365'],
            'valide_jusqu_au' => ['nullable', 'date'],
            'prefere' => ['nullable', 'boolean'],
            'actif' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'prix_unitaire.required' => 'Saisissez le prix d’achat.',
            'prix_unitaire.integer' => 'Le prix est un nombre entier de FCFA, sans décimales.',
            'quantite_minimale.regex' => 'Quantité invalide : 3 décimales au plus.',
        ];
    }

    public function donnees(): array
    {
        $d = $this->safe()->except(['article_id', 'fournisseur_id', 'prefere', 'actif']);
        $d['quantite_minimale'] = Qty::norm($d['quantite_minimale'] ?? '0');

        return $d + ['prefere' => $this->boolean('prefere'), 'actif' => $this->boolean('actif', true)];
    }
}
