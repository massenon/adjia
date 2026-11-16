<?php

namespace App\Http\Requests\Chat;

use Illuminate\Foundation\Http\FormRequest;

/** Demande de rappel du chat : nom, téléphone/WhatsApp, e-mail facultatif et consentement. */
class ChatRappelRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'cid' => ['required', 'string', 'max:100'],
            'nom' => ['required', 'string', 'min:2', 'max:120'],
            'telephone' => ['required', 'string', 'max:40', 'regex:/^\+?[0-9 ().-]{8,40}$/'],
            'email' => ['nullable', 'email:rfc', 'max:190'],
            'consentement' => ['accepted'],
            'website' => ['nullable', 'string', 'max:200'],
        ];
    }

    public function messages(): array
    {
        return [
            'nom.required' => 'Indiquez votre nom.',
            'telephone.required' => 'Indiquez un numéro de téléphone ou WhatsApp.',
            'telephone.regex' => 'Ce numéro ne semble pas valide.',
            'email.email' => 'Cette adresse e-mail ne semble pas valide.',
            'consentement.accepted' => 'Merci de cocher la case de consentement.',
        ];
    }
}
