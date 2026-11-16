<?php

namespace App\Http\Requests\Facturation;

use App\Services\Facturation\TotalsCalculator;
use App\Support\Facturation\Decimals;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Brouillon de devis, facture ou avoir (création et modification). Les totaux ne sont jamais acceptés du navigateur :
 * ils sont recalculés par TotalsCalculator.
 */
class DocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Autorisation : middleware permission + DocumentPolicy dans le contrôleur.
    }

    public function rules(): array
    {
        return [
            'client_id' => ['nullable', 'integer', 'exists:crm_clients,id,deleted_at,NULL'],
            'client_nom' => ['required', 'string', 'max:150'],
            'client_entreprise' => ['nullable', 'string', 'max:150'],
            'client_adresse' => ['nullable', 'string', 'max:255'],
            'client_email' => ['nullable', 'email', 'max:191'],
            'client_telephone' => ['nullable', 'string', 'max:30'],
            'client_ifu' => ['nullable', 'string', 'max:40'],
            'objet' => ['nullable', 'string', 'max:190'],
            'date_echeance' => ['nullable', 'date'],
            'validite_jusqu_au' => ['nullable', 'date'],
            'conditions' => ['nullable', 'string', 'max:3000'],
            'notes' => ['nullable', 'string', 'max:3000'],
            'lignes' => ['required', 'array', 'min:1', 'max:100'],
            'lignes.*.designation' => ['required', 'string', 'max:190'],
            'lignes.*.description' => ['nullable', 'string', 'max:2000'],
            'lignes.*.quantite' => ['required', 'regex:/^\d{1,7}([.,]\d{1,3})?$/'],
            'lignes.*.unite' => ['nullable', 'string', 'max:20'],
            'lignes.*.prix_unitaire' => ['required', 'integer', 'between:-' . TotalsCalculator::PRIX_MAX . ',' . TotalsCalculator::PRIX_MAX],
            'lignes.*.remise' => ['nullable', 'regex:/^\d{1,3}([.,]\d{1,2})?$/'],
            'lignes.*.tva_taux' => ['nullable', 'regex:/^\d{1,3}([.,]\d{1,2})?$/'],
            'lignes.*.produit_id' => ['nullable', 'integer', 'exists:products,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'lignes.required' => 'Ajoutez au moins une ligne.',
            'lignes.min' => 'Ajoutez au moins une ligne.',
            'lignes.*.designation.required' => 'La désignation de chaque ligne est obligatoire.',
            'lignes.*.quantite.required' => 'La quantité de chaque ligne est obligatoire.',
            'lignes.*.quantite.regex' => 'Quantité invalide : 3 décimales au plus.',
            'lignes.*.prix_unitaire.required' => 'Le prix unitaire de chaque ligne est obligatoire.',
            'lignes.*.prix_unitaire.integer' => 'Le prix unitaire est un nombre entier de FCFA, sans décimales.',
            'lignes.*.remise.regex' => 'Remise invalide : pourcentage avec 2 décimales au plus.',
            'lignes.*.tva_taux.regex' => 'Taux de TVA invalide : pourcentage avec 2 décimales au plus.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            foreach ((array) $this->input('lignes', []) as $i => $l) {
                $n = $i + 1;
                if (isset($l['quantite']) && preg_match('/^\d/', (string) $l['quantite']) && Decimals::scaled($l['quantite'], 3) <= 0) {
                    $v->errors()->add("lignes.$i.quantite", "Ligne $n : la quantité doit être supérieure à zéro.");
                }
                foreach (['remise' => 'La remise', 'tva_taux' => 'Le taux de TVA'] as $champ => $libelle) {
                    if (isset($l[$champ]) && preg_match('/^\d/', (string) $l[$champ]) && Decimals::scaled($l[$champ], 2) > 10000) {
                        $v->errors()->add("lignes.$i.$champ", "Ligne $n : $libelle ne peut pas dépasser 100 %.");
                    }
                }
            }
        });
    }

    /** Lignes nettoyées, dans l'ordre saisi. @return array<int, array<string, mixed>> */
    public function lignes(): array
    {
        return array_values($this->validated()['lignes']);
    }

    /** En-tête du document (sans les lignes). */
    public function entete(): array
    {
        return collect($this->validated())->except('lignes')->all();
    }
}
