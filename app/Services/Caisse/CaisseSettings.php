<?php

namespace App\Services\Caisse;

use App\Models\Facturation\Paiement;
use Illuminate\Support\Facades\DB;

/**
 * Réglages de la caisse (table caisse_parametres). Les informations de la société (raison sociale, IFU, RCCM, adresse,
 * téléphone, TVA) ne sont jamais dupliquées ici : elles viennent des paramètres de Facturation.
 */
class CaisseSettings
{
    public const DEFAUTS = [
        'remise_ligne_max_pct' => '20',
        'remise_globale_max_pct' => '10',
        'ticket_entete' => '',
        'ticket_remerciement' => 'Merci de votre visite !',
        'ticket_pied' => '',
        'ticket_qr' => '0',
        'verrou_minutes' => '5',
    ];

    /** Modes d'encaissement : libellé, référence de transaction exigée, rendu de monnaie possible. */
    public const MODES = [
        'especes' => ['reference' => false, 'rendu' => true],
        'mobile_money' => ['reference' => true, 'rendu' => false],
        'carte' => ['reference' => true, 'rendu' => false],
        'virement' => ['reference' => true, 'rendu' => false],
        'cheque' => ['reference' => true, 'rendu' => false],
    ];

    private ?array $cache = null;

    /** @return array<string, string> */
    public function tous(): array
    {
        return $this->cache ??= array_replace(self::DEFAUTS, array_map('strval', DB::table('caisse_parametres')->pluck('valeur', 'cle')->all()));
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
            DB::table('caisse_parametres')->upsert($lignes, ['cle'], ['valeur', 'updated_at']);
        }
        $this->cache = null;
    }

    /** Plafonds de remise en centièmes de pour cent (2000 = 20 %). */
    public function plafondLigne(): int
    {
        return $this->centiemes($this->get('remise_ligne_max_pct'));
    }

    public function plafondGlobal(): int
    {
        return $this->centiemes($this->get('remise_globale_max_pct'));
    }

    /** @return array<string, array{label: string, reference: bool, rendu: bool}> */
    public function modes(): array
    {
        $modes = [];
        foreach (self::MODES as $code => $regles) {
            $modes[$code] = ['label' => Paiement::MODES[$code] ?? $code] + $regles;
        }

        return $modes;
    }

    private function centiemes(string $pct): int
    {
        return (int) round(((float) str_replace(',', '.', $pct)) * 100);
    }
}
