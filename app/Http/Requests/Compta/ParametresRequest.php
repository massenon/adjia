<?php

namespace App\Http\Requests\Compta;

use App\Services\Compta\AccountMapping;
use Illuminate\Foundation\Http\FormRequest;

class ParametresRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Autorisation : middleware permission:compta-parametrer.
    }

    public function rules(): array
    {
        $rules = [
            'longueur_sequence' => ['required', 'integer', 'between:3,8'],
            'journaux' => ['nullable', 'array'],
            'journaux.*.libelle' => ['required', 'string', 'max:80'],
            'journaux.*.actif' => ['nullable', 'boolean'],
            'nouveau_journal.code' => ['nullable', 'string', 'regex:/^[A-Z]{2,6}$/', 'unique:compta_journaux,code'],
            'nouveau_journal.libelle' => ['nullable', 'required_with:nouveau_journal.code', 'string', 'max:80'],
            'nouveau_journal.type' => ['nullable', 'required_with:nouveau_journal.code', 'in:vente,achat,banque,caisse,mobile_money,od,a_nouveau'],
        ];
        foreach (array_keys((new AccountMapping())->tousLesLibelles()) as $cle) {
            // Un compte choisi doit exister dans le plan ; vide = rien n'est deviné (l'écriture reste en brouillon).
            $rules['mapping.' . str_replace('.', '__', $cle)] = ['nullable', 'string', 'exists:compta_comptes,code'];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'mapping.*.exists' => 'Ce compte n’existe pas dans le plan comptable.',
            'nouveau_journal.code.regex' => 'Le code du journal comporte 2 à 6 lettres majuscules.',
            'nouveau_journal.code.unique' => 'Ce code de journal existe déjà.',
            'journaux.*.libelle.required' => 'Chaque journal a un libellé.',
        ];
    }

    /** @return array<string, ?string> clé de correspondance => code de compte (les points des clés sont remplacés par « __ » dans le formulaire) */
    public function mapping(): array
    {
        $r = [];
        foreach ((array) $this->input('mapping', []) as $cle => $code) {
            $r[str_replace('__', '.', $cle)] = $code;
        }

        return $r;
    }
}
