<?php

namespace App\Http\Requests\Stock;

use App\Support\Stock\ArticleRules;
use App\Support\Stock\Qty;
use Illuminate\Foundation\Http\FormRequest;

/** Création et modification d'un article (mêmes règles que l'import CSV). */
class ArticleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Autorisation : middleware permission:stock-* sur la route.
    }

    public function rules(): array
    {
        return ArticleRules::regles($this->route('article')?->id) + [
            'produit_id' => ['nullable', 'integer', 'exists:products,id'],
            'suivre_ventes' => ['nullable', 'boolean'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return ArticleRules::messages();
    }

    /** Champs enregistrés (l'image est gérée par le contrôleur). */
    public function donnees(): array
    {
        $d = $this->safe()->except('image');
        $d['actif'] = $this->boolean('actif');
        $d['suivre_ventes'] = $this->boolean('suivre_ventes') && ! empty($d['produit_id']);
        $d['coefficient_achat'] = ($d['unite_achat_id'] ?? null) ? ($d['coefficient_achat'] ?? 1) : 1;
        foreach (['seuil_minimum', 'point_commande', 'quantite_cible'] as $champ) {
            $d[$champ] = Qty::norm($d[$champ] ?? '0');
        }

        return $d;
    }
}
