<?php

namespace App\Http\Requests\Crm;

use App\Support\Crm\MessagesValidation;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Base des FormRequests CRM : l'autorisation est portée par les middlewares de permission des routes.
 */
abstract class CrmRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function messages(): array
    {
        return MessagesValidation::messages();
    }

    public function attributes(): array
    {
        return MessagesValidation::attributs();
    }
}
