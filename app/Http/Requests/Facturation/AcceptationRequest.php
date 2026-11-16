<?php

namespace App\Http\Requests\Facturation;

use Illuminate\Foundation\Http\FormRequest;

/** Acceptation d'un devis depuis le lien client (l'accès est contrôlé par la signature de l'URL). */
class AcceptationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nom' => ['required', 'string', 'min:2', 'max:150'],
            'accord' => ['accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'nom.required' => 'Indiquez votre nom pour accepter le devis.',
            'accord.accepted' => 'Cochez la case pour confirmer votre accord.',
        ];
    }
}
