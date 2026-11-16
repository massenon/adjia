<?php

namespace Database\Seeders;

use App\Models\Stock\Emplacement;
use App\Models\Stock\Unite;
use Illuminate\Database\Seeder;

/**
 * Unités et emplacements par défaut du module Stock (aucune donnée fictive). Idempotent : ne modifie pas ce qui existe déjà.
 */
class StockDefaultsSeeder extends Seeder
{
    public const UNITES = [
        'feuille' => ['Feuille', 'feuille'],
        'm2' => ['Mètre carré', 'm²'],
        'metre' => ['Mètre', 'm'],
        'kg' => ['Kilogramme', 'kg'],
        'litre' => ['Litre', 'L'],
        'piece' => ['Pièce', 'pièce'],
        'rouleau' => ['Rouleau', 'rouleau'],
    ];

    public const EMPLACEMENTS = [
        'atelier' => ['Atelier', true],
        'magasin' => ['Magasin / boutique', false],
    ];

    public function run()
    {
        foreach (self::UNITES as $code => [$libelle, $symbole]) {
            Unite::firstOrCreate(['code' => $code], ['libelle' => $libelle, 'symbole' => $symbole]);
        }
        foreach (self::EMPLACEMENTS as $code => [$nom, $defaut]) {
            Emplacement::firstOrCreate(['code' => $code], ['nom' => $nom, 'par_defaut' => $defaut, 'actif' => true]);
        }
    }
}
