<?php

namespace App\Http\Requests\Chat;

use App\Models\Chat\ChatConversation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ConversationUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('chat-conversation-edit');
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['etiquettes' => array_values(array_unique(array_filter(array_map('trim', explode(',', (string) $this->input('etiquettes'))), fn ($v) => $v !== '')))]);
    }

    public function rules(): array
    {
        return [
            'statut' => ['required', Rule::in(array_keys(ChatConversation::STATUTS))],
            'notes' => ['nullable', 'string', 'max:3000'],
            'etiquettes' => ['array', 'max:10'],
            'etiquettes.*' => ['string', 'max:30'],
        ];
    }
}
