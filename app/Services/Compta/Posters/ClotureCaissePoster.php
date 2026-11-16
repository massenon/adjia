<?php

namespace App\Services\Compta\Posters;

use App\Models\Caisse\Session;

/**
 * Clôture d'une session de caisse : l'écart constaté entre les espèces comptées et les espèces attendues est comptabilisé
 * (manquant : débit « manquant de caisse », crédit caisse ; excédent : l'inverse). Sans écart, aucune écriture :
 * les ventes et encaissements de la session ont déjà été comptabilisés un par un. Journal CA.
 */
class ClotureCaissePoster extends Poster
{
    public const EVENEMENT = 'cloture';

    public function construire(Session $session): ?EcritureAPoster
    {
        $ecart = (int) $session->ecart;
        if ($ecart === 0 || $session->cloturee_le === null) {
            return null;
        }
        $libelle = 'Écart de caisse ' . $session->numero_z . ($ecart < 0 ? ' (manquant)' : ' (excédent)');
        $montant = abs($ecart);
        $caisse = $this->compteTresorerie('especes');

        $e = new EcritureAPoster('CA', $session->cloturee_le, $session->numero_z, $libelle, 'caisse_session', $session->id, self::EVENEMENT);
        if ($ecart < 0) {
            $e->ligne($this->mapping->code('ecart_caisse_perte'), $libelle, $montant, 0, null, 'Manquant de caisse')->ligne($caisse, $libelle, 0, $montant, null, 'Espèces');
        } else {
            $e->ligne($caisse, $libelle, $montant, 0, null, 'Espèces')->ligne($this->mapping->code('ecart_caisse_gain'), $libelle, 0, $montant, null, 'Excédent de caisse');
        }

        return $e;
    }
}
