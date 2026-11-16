<?php

namespace App\Services\Stock;

use RuntimeException;

/** Une sortie ou un transfert dépasserait la quantité disponible (le stock ne devient jamais négatif sans réglage explicite). */
class StockInsuffisantException extends RuntimeException
{
    public function __construct(public readonly string $disponible, public readonly string $demande, string $article = '')
    {
        parent::__construct(sprintf('Stock insuffisant%s : %s disponible, %s demandé.', $article !== '' ? ' pour « ' . $article . ' »' : '', $disponible, $demande));
    }
}
