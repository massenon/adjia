<?php

namespace App\Services\Compta\Posters;

use App\Models\Facturation\Document;

/** Facture pro forma émise (écriture préliminaire) : débit 411 Clients (TTC) ; crédit 70x Ventes (HT, selon le type de produit) et 4431 TVA facturée. Journal VE. */
class FactureEmisePoster extends Poster
{
    public const EVENEMENT = 'emission';

    public function construire(Document $facture): EcritureAPoster
    {
        $e = new EcritureAPoster('VE', $facture->date_emission, $facture->numero, 'Facture pro forma ' . $facture->numero . ' - ' . $facture->client_nom, 'fact_document', $facture->id, self::EVENEMENT);

        return $this->ecritureDocument($facture, $e, false);
    }
}
