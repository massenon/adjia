<?php

namespace App\Services\Compta\Posters;

use App\Models\Facturation\Document;

/** Avoir émis : contre-passation de la vente (débit 70x et 4431, crédit 411 du client). Journal VE. */
class AvoirPoster extends Poster
{
    public const EVENEMENT = 'emission';

    public function construire(Document $avoir): EcritureAPoster
    {
        $avoir->loadMissing('parent:id,numero');
        $e = new EcritureAPoster(
            'VE', $avoir->date_emission, $avoir->numero,
            'Avoir ' . $avoir->numero . ($avoir->parent ? ' sur facture pro forma ' . $avoir->parent->numero : '') . ' - ' . $avoir->client_nom,
            'fact_document', $avoir->id, self::EVENEMENT
        );

        return $this->ecritureDocument($avoir, $e, true);
    }
}
