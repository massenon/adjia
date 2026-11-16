<?php

namespace App\Http\Requests\Crm;

use App\Models\Crm\Interaction;
use Illuminate\Validation\Rule;

class InteractionRequest extends CrmRequest
{
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in(array_keys(Interaction::TYPES))],
            'resume' => ['required', 'string', 'max:2000'],
            'date_interaction' => ['nullable', 'date'],
        ];
    }
}
