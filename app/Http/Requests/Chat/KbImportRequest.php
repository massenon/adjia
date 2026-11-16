<?php

namespace App\Http\Requests\Chat;

use Illuminate\Foundation\Http\FormRequest;

class KbImportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('chat-kb-import');
    }

    public function rules(): array
    {
        return ['fichier' => ['required', 'file', 'mimes:csv,txt', 'max:1024']];
    }

    public function messages(): array
    {
        return [
            'fichier.required' => 'Choisissez un fichier CSV.',
            'fichier.mimes' => 'Le fichier doit être au format CSV.',
            'fichier.max' => 'Le fichier dépasse 1 Mo.',
        ];
    }
}
