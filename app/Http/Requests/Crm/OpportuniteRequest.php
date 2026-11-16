<?php

namespace App\Http\Requests\Crm;

use App\Models\Crm\Opportunite;
use Illuminate\Validation\Rule;

class OpportuniteRequest extends CrmRequest
{
    public function rules(): array
    {
        return [
            'client_id' => ['required', Rule::exists('crm_clients', 'id')->whereNull('deleted_at')],
            'titre' => ['required', 'string', 'max:190'],
            'montant' => ['required', 'integer', 'min:0', 'max:999999999999'],
            'etape' => ['required', Rule::in(array_keys(Opportunite::ETAPES))],
            'probabilite' => ['nullable', 'integer', 'min:0', 'max:100'],
            'date_cloture_prevue' => ['nullable', 'date'],
            'order_id' => ['nullable', 'integer', 'exists:orders,id'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'order_id' => $this->filled('order_id') ? $this->input('order_id') : null,
            'probabilite' => $this->filled('probabilite') ? $this->input('probabilite') : null,
        ]);
    }
}
