<?php

namespace App\Http\Requests\Chat;

use Illuminate\Foundation\Http\FormRequest;

class ChatMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'cid' => ['nullable', 'string', 'max:100'],
            'message' => ['required', 'string', 'min:1', 'max:' . (int) config('chat.max_message')],
        ];
    }

    public function messages(): array
    {
        return [
            'message.required' => 'Écrivez votre question.',
            'message.max' => 'Votre message est trop long (' . (int) config('chat.max_message') . ' caractères maximum).',
        ];
    }
}
