<?php

namespace App\Http\Requests\Stock;

use Illuminate\Foundation\Http\FormRequest;

class OrdreFabricationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Autorisation : middleware permission:stock-manufacturing.
    }

    public function rules(): array
    {
        return [
            'article_id' => ['required', 'integer', 'exists:stock_articles,id'],
            'emplacement_id' => ['required', 'integer', 'exists:stock_emplacements,id'],
            'quantite' => ['required', 'regex:/^\d{1,8}([.,]\d{1,3})?$/'],
            'commande_id' => ['nullable', 'integer', 'exists:orders,id'],
            'document_id' => ['nullable', 'integer', 'exists:fact_documents,id'],
            'date_prevue' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return ['quantite.regex' => 'Quantité invalide : nombre positif, 3 décimales au plus.', 'article_id.required' => 'Choisissez le produit à fabriquer.'];
    }
}
