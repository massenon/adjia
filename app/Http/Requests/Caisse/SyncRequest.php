<?php

namespace App\Http\Requests\Caisse;

use App\Services\Caisse\SyncService;
use Illuminate\Foundation\Http\FormRequest;

/** Enveloppe d'un envoi de ventes ; le détail de chaque vente est validé vente par vente (une erreur n'arrête pas les autres). */
class SyncRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Autorisation : middleware permission:caisse-vendre.
    }

    public function rules(): array
    {
        return ['ventes' => ['required', 'array', 'min:1', 'max:' . (SyncService::LOT_MAX * 4)]];
    }

    public function messages(): array
    {
        return ['ventes.required' => 'Aucune vente à synchroniser.', 'ventes.max' => 'Trop de ventes dans un seul envoi.'];
    }
}
