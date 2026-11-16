<?php

namespace App\Http\Requests\Compta;

use Illuminate\Foundation\Http\FormRequest;

class RapprochementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Autorisation : middleware permission:compta-saisir.
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('solde_releve')) {
            $this->merge(['solde_releve' => str_replace(["\u{00A0}", "\u{202F}", ' '], '', (string) $this->input('solde_releve'))]);
        }
    }

    public function rules(): array
    {
        return [
            'compte_id' => ['required', 'integer', 'exists:compta_comptes,id'],
            'date_releve' => ['required', 'date', 'before_or_equal:today'],
            'solde_releve' => ['required', 'integer', 'min:-9999999999999', 'max:9999999999999'],
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'compte_id.required' => 'Choisissez le compte de banque ou de Mobile Money.',
            'date_releve.required' => 'Indiquez la date du relevé.',
            'solde_releve.required' => 'Indiquez le solde final du relevé.',
            'solde_releve.integer' => 'Le solde est un nombre entier de FCFA, sans décimales.',
        ];
    }
}
