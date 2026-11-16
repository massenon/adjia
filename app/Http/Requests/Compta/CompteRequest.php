<?php

namespace App\Http\Requests\Compta;

use Illuminate\Foundation\Http\FormRequest;

class CompteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Autorisation : middleware permission:compta-parametrer.
    }

    public function rules(): array
    {
        return [
            'parent' => ['required', 'string', 'regex:/^\d{1,10}$/'],
            'code' => ['required', 'string', 'regex:/^[1-9]\d{2,9}$/'],
            'libelle' => ['required', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'parent.required' => 'Indiquez le compte parent.',
            'code.required' => 'Indiquez le code du sous-compte.',
            'code.regex' => 'Le code comporte de 3 à 10 chiffres et ne commence pas par 0.',
            'libelle.required' => 'Indiquez le libellé du sous-compte.',
        ];
    }
}
