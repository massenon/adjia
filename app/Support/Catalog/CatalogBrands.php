<?php

namespace App\Support\Catalog;

use Illuminate\Support\Facades\DB;

/** Marques « occasions » du catalogue (données : database/data/adjia_catalogue.php, clé 'marques'). */
class CatalogBrands
{
    /** Identifiant de la marque ; elle est créée si elle n'existe pas (recherche par slug, idempotent). */
    public static function id(string $key): int
    {
        [$name, $slug] = (require database_path('data/adjia_catalogue.php'))['marques'][$key];

        $existing = DB::table('brands')->where('en_BrandSlug', $slug)->value('id');

        return $existing ?: DB::table('brands')->insertGetId([
            'en_BrandName' => $name, 'fr_BrandName' => $name,
            'en_BrandSlug' => $slug, 'fr_BrandSlug' => $slug,
            'BrandImage' => '', 'Status' => 1, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }
}
