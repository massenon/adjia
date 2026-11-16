<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Le site étant entièrement francophone, la locale par défaut est « fr ».
 * En production, les colonnes en_* de ces tables contiennent le VRAI texte français saisi par le client
 * (le site tournait en locale « en »), alors que les colonnes fr_* contiennent de l'arabe, de l'anglais ou
 * le texte d'un thème étranger. Ce seeder recopie en_* vers fr_* pour que l'affichage soit en français.
 * Idempotent ; ne touche qu'aux lignes où en_* n'est pas vide.
 */
class FrenchContentSyncSeeder extends Seeder
{
    /** Tables de contenu éditorial concernées (les produits, catégories, marques et menus ont leur propre seeder). */
    public const TABLES = ['about_us_pages', 'homepages', 'sliders', 'banners', 'company_stories'];

    public function run(): void
    {
        foreach (self::TABLES as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            foreach (Schema::getColumnListing($table) as $column) {
                if (strncmp($column, 'fr_', 3) !== 0) {
                    continue;
                }
                $en = 'en_' . substr($column, 3);
                if (! Schema::hasColumn($table, $en)) {
                    continue;
                }
                DB::table($table)
                    ->whereNotNull($en)
                    ->where($en, '<>', '')
                    ->update([$column => DB::raw("`{$en}`")]);

                // Reste d'arabe sans équivalent en_* : on vide la colonne (repli automatique sur en_*)
                $key = Schema::hasColumn($table, 'id') ? 'id' : $column;
                DB::table($table)->whereNotNull($column)->select($key, $column)->get()
                    ->filter(fn ($row) => preg_match('/\p{Arabic}/u', (string) $row->{$column}))
                    ->each(fn ($row) => DB::table($table)->where($key, $row->{$key})->update([$column => '']));
            }
        }
    }
}
