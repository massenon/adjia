<?php

namespace App\Services\Compta\Posters;

use App\Models\Compta\Depense;

/**
 * Dépense ou charge courante : débit du compte de charge 6x (HT), débit 4452 TVA déductible (si TVA), crédit du compte de
 * trésorerie du mode de règlement, ou crédit 401 du fournisseur si la dépense est à payer plus tard (journal AC).
 */
class DepensePoster extends Poster
{
    public const EVENEMENT = 'depense';

    public function construire(Depense $depense): EcritureAPoster
    {
        $depense->loadMissing(['compte:id,code,libelle', 'fournisseur:id,raison_sociale']);
        $libelle = $depense->libelle . ($depense->fournisseur ? ' - ' . $depense->fournisseur->raison_sociale : '');
        $credit = $depense->mode === 'credit';
        $journal = $credit ? 'AC' : $this->journalTresorerie($depense->mode);

        $e = new EcritureAPoster($journal, $depense->date_depense, $depense->reference, $libelle, 'compta_depense', $depense->id, self::EVENEMENT);
        $e->ligne($depense->compte->code, $libelle, (int) $depense->montant_ht, 0);
        $e->ligne($this->mapping->code('tva.deductible'), 'TVA déductible : ' . $depense->libelle, (int) $depense->montant_tva, 0, null, 'TVA récupérable sur achats');
        if ($credit) {
            $e->ligne($this->mapping->code('fournisseur'), $libelle, 0, (int) $depense->montant_ttc, ['type' => 'fournisseur', 'id' => (int) $depense->fournisseur_id, 'nom' => $depense->fournisseur?->raison_sociale], 'Fournisseurs');
        } else {
            $e->ligne($this->compteTresorerie($depense->mode), $libelle, 0, (int) $depense->montant_ttc, null, 'Mode de règlement « ' . ($depense->libelleMode()) . ' »');
        }

        return $e;
    }
}
