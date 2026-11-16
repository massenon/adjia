<?php

namespace App\Http\Requests\Caisse;

use Illuminate\Foundation\Http\FormRequest;

class CloturerSessionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Autorisation : middleware permission:caisse-cloturer + SessionPolicy::cloturer.
    }

    public function rules(): array
    {
        return [
            'especes_comptees' => ['required', 'integer', 'min:0', 'max:999999999'],
            'note' => ['nullable', 'string', 'max:500'],
            'en_attente' => ['nullable', 'integer', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return ['required' => 'Saisissez le montant des espèces comptées.', 'integer' => 'Saisissez un montant entier en FCFA.', 'min' => 'Le montant ne peut pas être négatif.'];
    }
}
