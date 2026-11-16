<?php

namespace App\Services\Stock;

use Illuminate\Support\Facades\DB;

/**
 * Réglages du module Stock (table stock_parametres, éditables en administration).
 * Le destinataire des alertes n'est jamais écrit en dur : tant qu'il est vide, aucune alerte n'est envoyée.
 */
class StockSettings
{
    public const DEFAUTS = [
        'alerte_destinataire' => '',
        'autoriser_negatif' => '0',
        'prefixe_bc' => 'BC',
        'prefixe_of' => 'OF',
        'conditions_bc' => 'Livraison à l’atelier. Merci de confirmer la réception de ce bon de commande et la date de livraison.',
    ];

    private ?array $cache = null;

    /** @return array<string, string> */
    public function tous(): array
    {
        return $this->cache ??= array_replace(self::DEFAUTS, array_map('strval', DB::table('stock_parametres')->pluck('valeur', 'cle')->all()));
    }

    public function get(string $cle): string
    {
        return $this->tous()[$cle] ?? '';
    }

    /** @param array<string, ?string> $valeurs seules les clés connues sont enregistrées */
    public function enregistrer(array $valeurs): void
    {
        $lignes = [];
        foreach (array_intersect_key($valeurs, self::DEFAUTS) as $cle => $valeur) {
            $lignes[] = ['cle' => $cle, 'valeur' => (string) $valeur, 'created_at' => now(), 'updated_at' => now()];
        }
        if ($lignes !== []) {
            DB::table('stock_parametres')->upsert($lignes, ['cle'], ['valeur', 'updated_at']);
        }
        $this->cache = null;
    }

    public function autoriserNegatif(): bool
    {
        return $this->get('autoriser_negatif') === '1';
    }

    public function destinataireAlertes(): ?string
    {
        $adresse = trim($this->get('alerte_destinataire'));

        return filter_var($adresse, FILTER_VALIDATE_EMAIL) ? $adresse : null;
    }
}
