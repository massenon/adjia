<?php

namespace App\Http\Requests;

use App\Http\Controllers\Frontend\CheckoutController;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Formulaire de commande (client connecté ou invité) : nom, téléphone, adresse de livraison ; e-mail facultatif.
 * L'adresse de livraison est celle indiquée ici. Les montants ne viennent jamais du navigateur.
 */
class CheckoutOrderRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    protected function prepareForValidation()
    {
        $country = trim((string) $this->billing_country);
        $this->merge([
            // Le pays est enregistré sous son nom de liste (clé des frais de livraison et des taxes).
            'billing_country' => mb_strtolower($country) === 'bénin' ? 'Benin' : $country,
            'billing_email' => trim((string) $this->billing_email) ?: null,
            'billing_state' => trim((string) $this->billing_state) ?: null,
        ]);
    }

    public function rules()
    {
        return [
            'billing_name' => ['required', 'string', 'max:120'],
            'billing_phone' => ['required', 'string', 'max:30', 'regex:/^\+?[0-9][0-9 .\-()]{6,}$/'],
            'billing_email' => ['nullable', 'email', 'max:191'],
            'billing_street_address' => ['required', 'string', 'max:255'],
            'billing_state' => ['nullable', 'string', 'max:120'],
            'billing_country' => ['required', Rule::in(array_values(country()))],
            'payment' => ['required', Rule::in(array_keys(CheckoutController::ORDER_GATEWAYS))],
            'agree' => ['accepted'],
            'reminder_consent' => ['nullable', 'boolean'],
        ];
    }

    public function messages()
    {
        return [
            'billing_name.required' => 'Indiquez votre nom complet.',
            'billing_phone.required' => 'Indiquez votre numéro de téléphone pour que nous puissions vous joindre.',
            'billing_phone.regex' => 'Saisissez un numéro de téléphone valide (ex. +229 01 63 77 87 79).',
            'billing_email.email' => 'Saisissez une adresse e-mail valide ou laissez le champ vide.',
            'billing_street_address.required' => 'Indiquez votre adresse de livraison (quartier, rue, repère).',
            'billing_country.required' => 'Choisissez votre pays.',
            'billing_country.in' => 'Choisissez un pays de la liste.',
            'payment.required' => 'Choisissez un mode de paiement.',
            'payment.in' => 'Ce mode de paiement n’est pas disponible.',
            'agree.accepted' => 'Acceptez les conditions générales pour valider votre commande.',
            '*.max' => 'Ce champ est trop long.',
        ];
    }
}
