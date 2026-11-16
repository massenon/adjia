<?php

namespace App\Services\Stock;

use App\Models\Stock\Niveau;
use App\Support\Stock\Qty;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Seul point d'écriture de stock_niveaux. La ligne article × emplacement est créée si besoin puis verrouillée
 * (SELECT … FOR UPDATE) : deux sorties simultanées sont sérialisées et la seconde voit la quantité déjà diminuée.
 */
class StockLevelRepository
{
    /** Doit être appelé dans une transaction. */
    public function verrouiller(int $articleId, int $emplacementId): Niveau
    {
        if (DB::transactionLevel() < 1) {
            throw new LogicException('Les niveaux de stock se modifient dans une transaction.');
        }
        $lire = fn () => Niveau::where('article_id', $articleId)->where('emplacement_id', $emplacementId)->lockForUpdate()->first();

        $niveau = $lire();
        if ($niveau === null) {
            DB::table('stock_niveaux')->insertOrIgnore(['article_id' => $articleId, 'emplacement_id' => $emplacementId, 'quantite' => 0, 'created_at' => now(), 'updated_at' => now()]);
            $niveau = $lire();
        }

        return $niveau;
    }

    public function ecrire(Niveau $niveau, string $quantite): void
    {
        $niveau->forceFill(['quantite' => $quantite])->save();
    }

    /** Quantité totale d'un article, tous emplacements confondus. */
    public function total(int $articleId): string
    {
        return Qty::norm((string) Niveau::where('article_id', $articleId)->sum('quantite'));
    }
}
