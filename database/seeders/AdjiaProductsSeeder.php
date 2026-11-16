<?php

namespace Database\Seeders;

use App\Support\Catalog\CatalogBrands;
use App\Support\Catalog\ProductCopy;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Catalogue ADJIA : 18 nouveaux produits + réécriture des 10 produits actifs (idempotent).
 * Les images sont préparées par database/data/prepare_product_images.py (public/uploaded_files/product_image).
 * Produits fabriqués sur commande : stock volontairement élevé pour ne jamais afficher « rupture ».
 */
class AdjiaProductsSeeder extends Seeder
{
    public function run(): void
    {
        $data = require database_path('data/adjia_products.php');
        $brands = ['enseignes' => CatalogBrands::id('enseignes'), 'trophees' => CatalogBrands::id('trophees')];

        foreach ($data['nouveaux'] as $p) {
            $images = [];
            for ($i = 1; $i <= $p['images']; $i++) {
                $images[] = "{$p['slug']}-{$i}.jpg";
            }
            DB::table('products')->updateOrInsert(
                ['en_Product_Slug' => $p['slug']],
                $this->row($p, $brands[$p['brand']]) + [
                    'Category_Id' => $p['cat'],
                    'Primary_Image' => $images[0],
                    'Image2' => $images[1] ?? null,
                    'Image3' => $images[2] ?? null,
                    'Image4' => $images[3] ?? null,
                    'Image5' => $images[4] ?? null,
                    'Voucher' => strtoupper(substr(md5($p['slug']), 0, 6)),
                    'type' => 1,
                    'New_Arrival' => 1,
                    'Featured_Product' => $p['vedette'] ? 1 : 0,
                    'created_at' => now(),
                ]
            );
        }

        foreach ($data['existants'] as $id => $p) {
            $brandId = DB::table('products')->where('id', $id)->value('Brand_Id') ?? $brands['enseignes'];
            DB::table('products')->where('id', $id)->update($this->row($p + ['depuis' => false], $brandId));
        }
    }

    /** Colonnes textuelles communes (FR dans les colonnes en_ et fr_ : le site est entièrement francophone). */
    private function row(array $p, int $brandId): array
    {
        return ['Brand_Id' => $brandId]
            + ProductCopy::columns($p['nom'], $p['slug'], $p['accroche'], $p['atouts'], $p['fiche'], $p['meta'])
            + (isset($p['prix']) ? [
                'Price' => $p['prix'], 'Discount' => 0, 'Discount_Price' => $p['prix'], 'price_from' => $p['depuis'] ? 1 : 0,
            ] : []);
    }
}
