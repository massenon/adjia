<?php

namespace App\Http\Requests\Compta;

use Illuminate\Foundation\Http\FormRequest;

class ExerciceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Autorisation : middleware permission:compta-cloturer.
    }

    public function rules(): array
    {
        return [
            'date_debut' => ['required', 'date'],
            'date_fin' => ['required', 'date', 'after:date_debut'],
            'libelle' => ['nullable', 'string', 'max:60'],
        ];
    }

    public function messages(): array
    {
        return [
            'date_debut.required' => 'Indiquez le premier jour de l’exercice.',
            'date_fin.required' => 'Indiquez le dernier jour de l’exercice.',
            'date_fin.after' => 'Le dernier jour doit être postérieur au premier.',
        ];
    }
}
