<?php

namespace Database\Seeders;

use App\Support\Catalog\CatalogBrands;
use App\Support\Catalog\ProductClassifier;
use App\Support\Catalog\ProductCopy;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Reconstruction complète du catalogue ADJIA, idempotente (voir docs/CATALOGUE.md) :
 *  1. catégories (AdjiaCatalogSeeder) puis produits ADJIA rédigés (AdjiaProductsSeeder) ;
 *  2. produits hérités de l'import marketplace : reclassés, retitrés en français, réécrits (AIDA/FAB/StoryBrand) et réactivés ;
 *  3. doublons passés à Status=0 (rien n'est supprimé) ;
 *  4. libellés restés en anglais (étiquettes produit).
 * Prix : conservés tels quels ; le prix provisoire de l'import (10 000) devient « à partir de » et reste à valider.
 */
class AdjiaCatalogRebuildSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(AdjiaCatalogSeeder::class);

        $data = require database_path('data/adjia_catalogue.php');
        $snapshot = require database_path('data/adjia_catalogue_snapshot.php');
        $slugs = [];

        foreach ($data['produits'] as $id => [$cat, $marque, $nom, $gabarit, $accroche]) {
            $snap = $snapshot[$id];
            $prix = (float) $snap['prix'];
            $aConfirmer = (int) $prix === ProductCopy::PLACEHOLDER_PRICE;
            $slug = Str::slug($nom);
            $slugs[$slug] = ($slugs[$slug] ?? 0) + 1;
            if ($slugs[$slug] > 1) {
                $slug .= '-' . $id;
            }
            $g = $data['gabarits'][$gabarit];
            $fiche = $g['fiche'] + ProductCopy::tarif($prix, $aConfirmer);
            $images = $snap['images'];

            DB::table('products')->updateOrInsert(['id' => $id], ProductCopy::columns(
                $nom, $slug, $accroche, $g['atouts'], $fiche, ProductCopy::meta($nom, $prix, $aConfirmer)
            ) + [
                'Category_Id' => $cat,
                'Brand_Id' => CatalogBrands::id($marque),
                'Price' => $prix, 'Discount' => 0, 'Discount_Price' => $prix, 'price_from' => $aConfirmer ? 1 : 0,
                'Primary_Image' => $images[0],
                'Image2' => $images[1] ?? null, 'Image3' => $images[2] ?? null, 'Image4' => $images[3] ?? null, 'Image5' => $images[4] ?? null,
                'ItemTag' => null, 'type' => 1, 'On_Sale' => 1, 'Sold' => 0,
                'Voucher' => strtoupper(substr(md5($slug), 0, 6)),
            ]);
        }

        // Produits ADJIA rédigés (nouveaux produits par slug, anciens actifs par identifiant). Les anciens actifs sont
        // d'abord créés s'ils manquent (base vierge) afin que les identifiants de la production restent réservés.
        $existants = require database_path('data/adjia_products.php');
        foreach ($data['existants_marques'] as $id => $marque) {
            $p = $existants['existants'][$id];
            DB::table('products')->insertOrIgnore(['id' => $id] + ProductCopy::columns($p['nom'], $p['slug'], $p['accroche'], $p['atouts'], $p['fiche'], $p['meta']) + [
                'Category_Id' => ProductClassifier::classify($p['nom']), 'Brand_Id' => CatalogBrands::id($marque),
                'Price' => $snapshot[$id]['prix'], 'Discount' => 0, 'Discount_Price' => $snapshot[$id]['prix'],
                'Primary_Image' => $snapshot[$id]['images'][0],
                'Image2' => $snapshot[$id]['images'][1] ?? null, 'Image3' => $snapshot[$id]['images'][2] ?? null,
                'Image4' => $snapshot[$id]['images'][3] ?? null, 'Image5' => $snapshot[$id]['images'][4] ?? null,
                'Voucher' => strtoupper(substr(md5($p['slug']), 0, 6)), 'type' => 1, 'created_at' => now(),
            ]);
        }
        $this->call(AdjiaProductsSeeder::class);

        DB::table('products')->whereIn('id', $data['doublons'])->update(['Status' => 0, 'updated_at' => now()]);

        // Produits déjà actifs : marque cohérente et catégorie issue des règles de classement.
        foreach ($data['existants_marques'] as $id => $marque) {
            DB::table('products')->where('id', $id)->update([
                'Brand_Id' => CatalogBrands::id($marque),
                'Category_Id' => ProductClassifier::classify($existants['existants'][$id]['nom']),
            ]);
        }

        // Étiquettes en anglais (NEW / HOT) : le badge de la carte produit les affichait telles quelles.
        DB::table('item_tags')->where('name', 'NEW')->update(['name' => 'Nouveau']);
        DB::table('item_tags')->where('name', 'HOT')->update(['name' => 'Populaire']);
        DB::table('products')->whereIn('ItemTag', ['NEW', 'HOT'])->update(['ItemTag' => null]);
    }
}
