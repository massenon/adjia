<?php

namespace App\Services\Compta\Posters;

use App\Models\Facturation\Paiement;

/** Paiement d'une facture pro forma : débit du compte de trésorerie du mode de paiement (caisse, banque, Mobile Money), crédit 411 du client. */
class PaiementPoster extends Poster
{
    public const EVENEMENT = 'encaissement';

    public function construire(Paiement $paiement): EcritureAPoster
    {
        $paiement->loadMissing('document');
        $facture = $paiement->document;
        $mode = $this->libelleMode($paiement->mode);
        $libelle = 'Règlement facture pro forma ' . $facture->numero . ' (' . $mode . ') - ' . $facture->client_nom;

        $e = new EcritureAPoster($this->journalTresorerie($paiement->mode), $paiement->date_paiement, $paiement->reference ?: $facture->numero, $libelle, 'fact_paiement', $paiement->id, self::EVENEMENT);
        $e->ligne($this->compteTresorerie($paiement->mode), $libelle, (int) $paiement->montant, 0, null, 'Mode de paiement « ' . $mode . ' »');
        $e->ligne($this->mapping->code('client'), $libelle, 0, (int) $paiement->montant, $this->tiersClient($facture), 'Clients');

        return $e;
    }
}
