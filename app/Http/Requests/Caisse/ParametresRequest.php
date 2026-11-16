<?php

namespace App\Http\Requests\Caisse;

use Illuminate\Foundation\Http\FormRequest;

class ParametresRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Autorisation : middleware permission:caisse-parametres.
    }

    public function rules(): array
    {
        return [
            'remise_ligne_max_pct' => ['required', 'numeric', 'min:0', 'max:100'],
            'remise_globale_max_pct' => ['required', 'numeric', 'min:0', 'max:100'],
            'ticket_entete' => ['nullable', 'string', 'max:300'],
            'ticket_remerciement' => ['nullable', 'string', 'max:200'],
            'ticket_pied' => ['nullable', 'string', 'max:300'],
            'ticket_qr' => ['nullable', 'boolean'],
            'verrou_minutes' => ['required', 'integer', 'min:1', 'max:120'],
            'points_vente' => ['required', 'array'],
            'points_vente.*.nom' => ['required', 'string', 'max:120'],
            'points_vente.*.format_ticket' => ['required', 'in:80,58'],
            'points_vente.*.emplacement_id' => ['nullable', 'integer', 'exists:stock_emplacements,id'],
            'points_vente.*.actif' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return ['required' => 'Ce champ est obligatoire.', 'numeric' => 'Saisissez un nombre.', 'max' => 'Valeur trop grande.', 'min' => 'Valeur trop petite.', 'in' => 'Valeur inconnue.', 'exists' => 'Emplacement inconnu.'];
    }

    /** @return array<string, string> */
    public function reglages(): array
    {
        $v = $this->validated();

        return [
            'remise_ligne_max_pct' => (string) $v['remise_ligne_max_pct'],
            'remise_globale_max_pct' => (string) $v['remise_globale_max_pct'],
            'ticket_entete' => (string) ($v['ticket_entete'] ?? ''),
            'ticket_remerciement' => (string) ($v['ticket_remerciement'] ?? ''),
            'ticket_pied' => (string) ($v['ticket_pied'] ?? ''),
            'ticket_qr' => $this->boolean('ticket_qr') ? '1' : '0',
            'verrou_minutes' => (string) $v['verrou_minutes'],
        ];
    }
}
