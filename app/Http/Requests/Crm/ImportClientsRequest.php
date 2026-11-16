<?php

namespace App\Http\Requests\Crm;

class ImportClientsRequest extends CrmRequest
{
    public function rules(): array
    {
        $max = (int) config('crm.import.taille_max_ko');

        return [
            'fichier' => ['required', 'file', 'mimes:csv,txt', 'mimetypes:text/csv,text/plain,application/csv,application/vnd.ms-excel', "max:$max"],
            'tout_annuler' => ['nullable', 'boolean'],
        ];
    }
}
