<?php

namespace App\Http\Requests\Chat;

use App\Services\Chat\ClaudeClient;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReglagesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('chat-settings');
    }

    public function rules(): array
    {
        return [
            'actif' => ['nullable', 'boolean'],
            'mode' => ['required', Rule::in(['retrieval', 'ia'])],
            'modele' => ['required', Rule::in(array_keys(ClaudeClient::MODELES))],
            'quota_ia_quotidien' => ['required', 'integer', 'between:0,100000'],
            'seuil_confiance' => ['required', 'numeric', 'between:0.1,1'],
            'accueil' => ['required', 'string', 'max:400'],
            'retention_jours' => ['required', 'integer', 'between:1,3650'],
        ];
    }

    public function messages(): array
    {
        return [
            'seuil_confiance.between' => 'Le seuil doit être compris entre 0,1 et 1.',
            'retention_jours.between' => 'La durée de conservation doit être comprise entre 1 et 3650 jours.',
        ];
    }
}
