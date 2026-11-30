<?php

namespace App\Http\Requests\Facturation;

use Illuminate\Foundation\Http\FormRequest;

class ParametresRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Autorisation : middleware permission:facturation-settings.
    }

    public function rules(): array
    {
        return [
            'raison_sociale' => ['required', 'string', 'max:150'],
            'adresse' => ['nullable', 'string', 'max:255'],
            'telephone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:191'],
            'ifu' => ['nullable', 'string', 'max:40'],
            'rccm' => ['nullable', 'string', 'max:60'],
            'coordonnees_bancaires' => ['nullable', 'string', 'max:1000'],
            'mobile_money' => ['nullable', 'string', 'max:1000'],
            'tva_active' => ['required', 'in:0,1'],
            'tva_taux' => ['required', 'regex:/^\d{1,2}([.,]\d{1,2})?$/'],
            'mention_sans_tva' => ['nullable', 'string', 'max:255'],
            'mentions_legales' => ['nullable', 'string', 'max:2000'],
            'mention_pro_forma' => ['required', 'string', 'max:500'],
            'conditions_paiement' => ['nullable', 'string', 'max:2000'],
            'conditions_devis' => ['nullable', 'string', 'max:2000'],
            'delai_echeance_jours' => ['required', 'integer', 'between:0,365'],
            'validite_devis_jours' => ['required', 'integer', 'between:1,365'],
            'lien_validite_jours' => ['required', 'integer', 'between:1,365'],
            'prefixe_devis' => ['required', 'regex:/^[A-Z0-9]{1,8}$/'],
            'prefixe_facture' => ['required', 'regex:/^[A-Z0-9]{1,8}$/', 'different:prefixe_devis', 'different:prefixe_avoir'],
            'prefixe_avoir' => ['required', 'regex:/^[A-Z0-9]{1,8}$/', 'different:prefixe_devis'],
            'logo' => ['nullable', 'file', 'mimes:png,jpg,jpeg', 'max:1024'],
            'supprimer_logo' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'raison_sociale.required' => 'La raison sociale est obligatoire.',
            'mention_pro_forma.required' => 'La mention des factures pro forma est obligatoire.',
            'tva_taux.regex' => 'Taux de TVA invalide (ex. 18 ou 5,5).',
            'prefixe_devis.regex' => 'Préfixe invalide : 1 à 8 lettres majuscules ou chiffres.',
            'prefixe_facture.regex' => 'Préfixe invalide : 1 à 8 lettres majuscules ou chiffres.',
            'prefixe_avoir.regex' => 'Préfixe invalide : 1 à 8 lettres majuscules ou chiffres.',
            '*.different' => 'Les trois préfixes de numérotation doivent être différents.',
            'logo.mimes' => 'Le logo doit être une image PNG ou JPEG.',
            'logo.max' => 'Le logo ne doit pas dépasser 1 Mo.',
        ];
    }
}
