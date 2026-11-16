<?php

namespace App\Http\Requests\Facturation;

use Illuminate\Foundation\Http\FormRequest;

class AvoirRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Autorisation : middleware permission + DocumentPolicy::credit dans le contrôleur.
    }

    public function rules(): array
    {
        return [
            'motif' => ['required', 'string', 'max:255'],
            'quantites' => ['nullable', 'array', 'max:100'],
            'quantites.*' => ['nullable', 'regex:/^\d{1,7}([.,]\d{1,3})?$/'],
        ];
    }

    public function messages(): array
    {
        return [
            'motif.required' => 'Indiquez le motif de l’avoir.',
            'quantites.*.regex' => 'Quantité invalide : 3 décimales au plus.',
        ];
    }
}
