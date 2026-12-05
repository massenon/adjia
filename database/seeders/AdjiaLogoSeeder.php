<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/**
 * Nouvelle identité visuelle (triangle jaune et lettres ADJIA noires), idempotent.
 * Les fichiers sources versionnés sont dans public/frontend/amerce/images/logo ; ils sont copiés dans
 * public/uploaded_files (dossier non versionné, lu par les réglages du site, les e-mails, les PDF et l'administration),
 * puis les réglages main_logo, footer_logo et favicon pointent vers ces copies.
 */
class AdjiaLogoSeeder extends Seeder
{
    private const SOURCE = 'frontend/amerce/images/logo';

    /** Réglage => [fichier source, dossier de destination]. */
    private const REGLAGES = [
        'main_logo' => ['logo-adjia-480.png', IMG_LOGO_PATH],
        'footer_logo' => ['logo-adjia-480.png', IMG_LOGO_PATH],
        'favicon' => ['favicon-adjia.png', IMG_FAVICON_PATH],
    ];

    public function run(): void
    {
        foreach (self::REGLAGES as $slug => [$fichier, $dossier]) {
            File::ensureDirectoryExists(public_path($dossier));
            File::copy(public_path(self::SOURCE . '/' . $fichier), public_path($dossier . $fichier));
            DB::table('settings')->updateOrInsert(['slug' => $slug], ['value' => $fichier, 'updated_at' => now()]);
        }
    }
}
