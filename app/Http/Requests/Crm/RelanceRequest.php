<?php

namespace App\Http\Requests\Crm;

use App\Models\Crm\Relance;
use Illuminate\Validation\Rule;

class RelanceRequest extends CrmRequest
{
    public function rules(): array
    {
        return [
            'client_id' => ['required', Rule::exists('crm_clients', 'id')->whereNull('deleted_at')],
            'opportunite_id' => ['nullable', Rule::exists('crm_opportunites', 'id')->where('client_id', $this->input('client_id'))->whereNull('deleted_at')],
            'canal' => ['required', Rule::in(array_keys(Relance::CANAUX))],
            'echeance' => ['required', 'date'],
            'message' => ['nullable', 'string', 'max:1000'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['opportunite_id' => $this->filled('opportunite_id') ? $this->input('opportunite_id') : null]);
    }
}
