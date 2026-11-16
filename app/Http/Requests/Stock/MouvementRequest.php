<?php

namespace App\Http\Requests\Stock;

use App\Models\Stock\Mouvement;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Mouvement manuel : entrée, sortie, transfert ou ajustement (quantité comptée). */
class MouvementRequest extends FormRequest
{
    public const OPERATIONS = [
        'entree' => 'Entrée', 'sortie' => 'Sortie', 'transfert' => 'Transfert', 'ajustement' => 'Ajustement (quantité comptée)',
    ];

    /** Types proposés pour chaque opération. */
    public const TYPES = [
        'entree' => [Mouvement::ENTREE_ACHAT, Mouvement::RETOUR],
        'sortie' => [Mouvement::SORTIE_FABRICATION, Mouvement::SORTIE_VENTE, Mouvement::PERTE],
    ];

    public function authorize(): bool
    {
        return true; // Autorisation : middleware permission:stock-movement.
    }

    public function rules(): array
    {
        $operation = $this->input('operation');

        return [
            'operation' => ['required', Rule::in(array_keys(self::OPERATIONS))],
            'article_id' => ['required', 'integer', 'exists:stock_articles,id'],
            'emplacement_id' => ['required', 'integer', 'exists:stock_emplacements,id'],
            'emplacement_vers_id' => ['nullable', 'required_if:operation,transfert', 'integer', 'different:emplacement_id', 'exists:stock_emplacements,id'],
            'type' => [Rule::requiredIf(in_array($operation, ['entree', 'sortie'], true)), 'nullable', Rule::in(self::TYPES[$operation] ?? [])],
            'quantite' => ['required', 'regex:/^\d{1,11}([.,]\d{1,3})?$/'],
            'cout' => ['nullable', 'integer', 'min:0', 'max:999999999'],
            'reference' => ['nullable', 'string', 'max:80'],
            'motif' => [Rule::requiredIf($operation === 'ajustement' || $this->input('type') === Mouvement::PERTE), 'nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'quantite.required' => 'Saisissez une quantité.',
            'quantite.regex' => 'Quantité invalide : nombre positif, 3 décimales au plus.',
            'motif.required' => 'Le motif est obligatoire pour un ajustement ou une perte.',
            'emplacement_vers_id.required_if' => 'Choisissez l’emplacement d’arrivée.',
            'emplacement_vers_id.different' => 'Les deux emplacements doivent être différents.',
            'type.required' => 'Choisissez le type de mouvement.',
            'type.in' => 'Ce type ne correspond pas à l’opération choisie.',
        ];
    }
}
