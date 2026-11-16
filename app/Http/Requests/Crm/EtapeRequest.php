<?php

namespace App\Http\Requests\Crm;

use App\Models\Crm\Opportunite;
use Illuminate\Validation\Rule;

class EtapeRequest extends CrmRequest
{
    public function rules(): array
    {
        return ['etape' => ['required', Rule::in(array_keys(Opportunite::ETAPES))]];
    }
}
