<?php

namespace App\Http\Requests\Compta;

use App\Models\Compta\Ecriture;
use Illuminate\Foundation\Http\FormRequest;

class EcritureRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Avant toute validation : modifier un brouillon (update) ou créer une écriture (create) ; une écriture validée est refusée (403).
        $ecriture = $this->route('ecriture');

        return $ecriture instanceof Ecriture ? $this->user()->can('update', $ecriture) : $this->user()->can('create', Ecriture::class);
    }

    public function rules(): array
    {
        return [
            'journal_id' => ['required', 'integer', 'exists:compta_journaux,id'],
            'date_ecriture' => ['required', 'date'],
            'piece' => ['nullable', 'string', 'max:80'],
            'libelle' => ['required', 'string', 'max:255'],
            'lignes' => ['required', 'array', 'min:2', 'max:200'],
            'lignes.*.compte' => ['nullable', 'string', 'max:300'],
            'lignes.*.libelle' => ['nullable', 'string', 'max:255'],
            'lignes.*.debit' => ['nullable', 'integer', 'min:0', 'max:9999999999999'],
            'lignes.*.credit' => ['nullable', 'integer', 'min:0', 'max:9999999999999'],
            'lignes.*.tiers_id' => ['nullable', 'integer', 'min:1'],
            'action' => ['nullable', 'in:brouillon,valider'],
        ];
    }

    public function messages(): array
    {
        return [
            'journal_id.required' => 'Choisissez le journal.',
            'date_ecriture.required' => 'Indiquez la date de l’écriture.',
            'libelle.required' => 'Indiquez le libellé de l’écriture.',
            'lignes.required' => 'Saisissez au moins deux lignes.',
            'lignes.min' => 'Une écriture comporte au moins deux lignes.',
            'lignes.*.debit.integer' => 'Les montants sont des nombres entiers de FCFA, sans décimales.',
            'lignes.*.credit.integer' => 'Les montants sont des nombres entiers de FCFA, sans décimales.',
            'lignes.*.debit.min' => 'Un montant ne peut pas être négatif.',
            'lignes.*.credit.min' => 'Un montant ne peut pas être négatif.',
        ];
    }

    /** @return array<string, mixed> */
    public function entete(): array
    {
        return $this->safe()->only(['journal_id', 'date_ecriture', 'piece', 'libelle']);
    }

    /**
     * Lignes saisies : le code du compte est lu au début du champ (« 4111 - Clients » donne 4111), les lignes vides sont ignorées.
     *
     * @return array<int, array<string, mixed>>
     */
    public function lignes(): array
    {
        $lignes = [];
        foreach ($this->validated()['lignes'] as $l) {
            preg_match('/^\s*(\d+)/', (string) ($l['compte'] ?? ''), $m);
            $debit = (int) ($l['debit'] ?? 0);
            $credit = (int) ($l['credit'] ?? 0);
            if (! isset($m[1]) && $debit === 0 && $credit === 0) {
                continue;
            }
            $lignes[] = ['compte' => $m[1] ?? '', 'libelle' => $l['libelle'] ?? null, 'debit' => $debit, 'credit' => $credit, 'tiers_id' => $l['tiers_id'] ?? null];
        }

        return $lignes;
    }

    public function valider(): bool
    {
        return $this->input('action') === 'valider';
    }
}
