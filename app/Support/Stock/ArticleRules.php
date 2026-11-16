<?php

namespace App\Support\Stock;

use App\Models\Stock\Article;
use Illuminate\Validation\Rule;

/** Règles de validation d'un article, communes au formulaire et à l'import CSV. */
class ArticleRules
{
    public static function regles(?int $ignorerId = null): array
    {
        return [
            'reference' => ['required', 'string', 'max:60', 'regex:/^[A-Za-z0-9._\/-]+$/', Rule::unique('stock_articles', 'reference')->ignore($ignorerId)],
            'nom' => ['required', 'string', 'max:190'],
            'type' => ['required', Rule::in(array_keys(Article::TYPES))],
            'categorie_id' => ['nullable', 'integer', 'exists:stock_categories,id'],
            'unite_stock_id' => ['required', 'integer', 'exists:stock_unites,id'],
            'unite_achat_id' => ['nullable', 'integer', 'exists:stock_unites,id'],
            'coefficient_achat' => ['nullable', 'numeric', 'gt:0', 'max:99999999'],
            'seuil_minimum' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'point_commande' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'quantite_cible' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'actif' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:3000'],
        ];
    }

    public static function messages(): array
    {
        return [
            'reference.regex' => 'La référence ne peut contenir que des lettres, chiffres et . _ / -',
            'reference.unique' => 'Cette référence existe déjà.',
            'required' => 'Ce champ est obligatoire.',
            'gt' => 'La valeur doit être supérieure à zéro.',
            'numeric' => 'Saisissez un nombre.',
            'min' => 'La valeur ne peut pas être négative.',
        ];
    }
}
