<?php

namespace App\Http\Requests\Stock;

use Illuminate\Foundation\Http\FormRequest;

class ImportArticlesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Autorisation : middleware permission:stock-import.
    }

    public function rules(): array
    {
        return ['fichier' => ['required', 'file', 'mimes:csv,txt', 'max:2048']];
    }

    public function messages(): array
    {
        return ['fichier.required' => 'Choisissez un fichier CSV.', 'fichier.mimes' => 'Le fichier doit être au format CSV.', 'fichier.max' => 'Le fichier ne doit pas dépasser 2 Mo.'];
    }
}
