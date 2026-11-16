<?php

namespace App\Http\Requests\Compta;

use App\Models\Compta\Depense;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DepenseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Autorisation : middleware permission:compta-saisir.
    }

    protected function prepareForValidation(): void
    {
        // Le compte se choisit dans une liste de recherche : « 6241 - Entretien… » donne 6241.
        if ($this->filled('compte')) {
            preg_match('/^\s*(\d+)/', (string) $this->input('compte'), $m);
            $this->merge(['compte' => $m[1] ?? $this->input('compte')]);
        }
    }

    public function rules(): array
    {
        return [
            'date_depense' => ['required', 'date', 'before_or_equal:today'],
            'libelle' => ['required', 'string', 'max:190'],
            'compte' => ['required', 'string', 'exists:compta_comptes,code'],
            'montant_ttc' => ['required', 'integer', 'min:1', 'max:9999999999'],
            'tva_taux' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'mode' => ['required', Rule::in(array_keys(Depense::MODES))],
            'fournisseur_id' => ['nullable', 'integer', 'exists:stock_fournisseurs,id'],
            'reference' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:255'],
            'justificatif' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ];
    }

    public function messages(): array
    {
        return [
            'date_depense.required' => 'Indiquez la date de la dépense.',
            'date_depense.before_or_equal' => 'La date de la dépense ne peut pas être dans le futur.',
            'libelle.required' => 'Indiquez ce qui a été payé.',
            'compte.required' => 'Choisissez le compte de charge.',
            'compte.exists' => 'Ce compte n’existe pas dans le plan comptable.',
            'montant_ttc.required' => 'Indiquez le montant payé.',
            'montant_ttc.integer' => 'Le montant est un nombre entier de FCFA, sans décimales.',
            'montant_ttc.min' => 'Le montant doit être supérieur à zéro.',
            'mode.required' => 'Choisissez le mode de règlement.',
            'justificatif.mimes' => 'Le justificatif doit être un PDF, une photo JPG ou PNG.',
            'justificatif.max' => 'Le justificatif ne doit pas dépasser 5 Mo.',
        ];
    }
}
