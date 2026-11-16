<?php

namespace App\Http\Requests\Crm;

use App\Models\Crm\Client;
use App\Support\Crm\PhoneNumber;
use Illuminate\Validation\Rule;

class ClientRequest extends CrmRequest
{
    /**
     * Règles partagées avec l'import CSV (qui gère lui-même les doublons : $unicite = false).
     * $ignoreId exclut un client de la détection de doublons.
     */
    public static function regles(?int $ignoreId = null, bool $unicite = true): array
    {
        $unique = fn (string $colonne) => $unicite ? [Rule::unique('crm_clients', $colonne)->whereNull('deleted_at')->ignore($ignoreId)] : [];

        return [
            'nom' => ['required', 'string', 'max:150'],
            'entreprise' => ['nullable', 'string', 'max:150'],
            'telephone' => ['nullable', 'regex:/^\+?[0-9]{6,20}$/', ...$unique('telephone')],
            'whatsapp' => ['nullable', 'regex:/^\+?[0-9]{6,20}$/'],
            'email' => ['nullable', 'email:rfc', 'max:191', ...$unique('email')],
            'adresse' => ['nullable', 'string', 'max:255'],
            'ville' => ['nullable', 'string', 'max:100'],
            'source' => ['required', Rule::in(array_keys(Client::SOURCES))],
            'statut' => ['required', Rule::in(array_keys(Client::STATUTS))],
            'etiquettes' => ['nullable', 'array', 'max:10'],
            'etiquettes.*' => ['string', 'max:30'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'responsable_id' => ['nullable', Rule::exists('users', 'id')->where('is_admin', 1)],
            'consentement_newsletter' => ['boolean'],
        ];
    }

    /** Transforme « a, b » en tableau d'étiquettes uniques. */
    public static function etiquettes($valeur): array
    {
        $liste = is_array($valeur) ? $valeur : explode(',', (string) $valeur);

        return array_values(array_unique(array_filter(array_map('trim', $liste), fn ($e) => $e !== '')));
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'telephone' => PhoneNumber::normalize($this->input('telephone')),
            'whatsapp' => PhoneNumber::normalize($this->input('whatsapp')),
            'email' => ($e = trim((string) $this->input('email'))) === '' ? null : mb_strtolower($e),
            'etiquettes' => self::etiquettes($this->input('etiquettes')),
            'consentement_newsletter' => $this->boolean('consentement_newsletter'),
            'responsable_id' => $this->filled('responsable_id') ? $this->input('responsable_id') : null,
        ]);
    }

    public function rules(): array
    {
        return self::regles($this->route('client')?->id);
    }
}
