<?php

namespace App\Http\Requests\Caisse;

use Illuminate\Foundation\Http\FormRequest;

class PinRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Autorisation : middleware permission:caisse-vendre.
    }

    public function rules(): array
    {
        return [
            'pin' => ['required', 'digits_between:4,6'],
            'pin_confirmation' => ['sometimes', 'same:pin'],
            'mot_de_passe' => ['sometimes', 'required', 'string'],
        ];
    }

    public function messages(): array
    {
        return ['pin.required' => 'Saisissez le code PIN.', 'pin.digits_between' => 'Le code PIN comporte 4 à 6 chiffres.', 'pin_confirmation.same' => 'Les deux codes ne sont pas identiques.', 'mot_de_passe.required' => 'Saisissez votre mot de passe.'];
    }
}
