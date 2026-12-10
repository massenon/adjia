<?php

namespace Database\Seeders;

use App\Models\Admin\Product;
use App\Models\Realisation;
use Illuminate\Database\Seeder;

/**
 * Relie les produits de la boutique aux vidéos de réalisations ADJIA de la même famille : la fiche produit affiche alors
 * une section « Nos réalisations » avec ces vidéos. Un produit sans vidéo correspondante n'a aucun lien (donc pas de section).
 *
 * Relançable : un produit qui a déjà au moins un lien n'est jamais touché (les liens ajoutés, retirés ou réordonnés dans
 * l'administration sont conservés tels quels). Les produits et les vidéos sont retrouvés par leur adresse et par le numéro du
 * fichier (atelier-adjia-realisation-NN.mp4), jamais par leur identifiant, qui diffère entre les environnements.
 * Une vidéo ou un produit absent est ignoré. Maximum 6 vidéos par produit, la plus pertinente d'abord.
 */
class ProduitsRealisationsSeeder extends Seeder
{
    public const MAX = 6;

    /** slug du produit => numéros des vidéos de réalisation (NN du fichier), par ordre de pertinence. */
    public const LIENS = [
        // Enseignes extérieures
        'enseigne-exterieure-lumineuse-3d' => ['31', '26', '46', '44', '02'],
        'enseigne-exterieure-creusee-lumineuse' => ['37', '35'],
        'enseigne-exterieure-3d-non-lumineuse' => ['30', '38', '25', '11'],
        // Enseignes drapeau double face
        'enseigne-drapeau-double-face-lumineuse' => ['06', '40', '42'],
        'enseigne-drapeau-circulaire-double-face-lumineuse-70-cm' => ['06', '40', '42'],
        // Enseignes intérieures
        'enseigne-interieure-circulaire-lumineuse-3d-60-cm' => ['04', '29', '32', '34', '45'],
        'enseigne-interieure-lumineuse-3d-100x50-cm' => ['26', '46', '02'],
        'enseigne-3d-lumineuse-interieure' => ['26', '46', '02'],
        'enseigne-interieure-impression-3d-50x50-cm' => ['03', '43', '35'],
        'enseigne-interieure-acrylique-lettres-dorees' => ['38', '25'],
        'enseigne-interieure-3d-non-lumineuse' => ['30', '11'],
        // Plaques et signalétique
        'signaletique-porte-34x8-cm' => ['22', '23', '36', '39', '28'],
        'plaque-professionnelle-impression-uv' => ['08', '12', '21', '24'],
        'plaque-professionnelle-a3-impression-uv' => ['08', '12', '21', '24'],
        // Kakémono et roll-up
        'roll-up-85x200-cm' => ['01', '09'],
        // Figurines
        'figurine-personnalisee-acrylique' => ['33', '41'],
        // Trophées
        'trophee-acrylique-imprime-couleur' => ['14', '15', '16', '18', '17', '05'],
        'trophee-acrylique-sur-mesure' => ['19', '20', '18', '05', '10', '13'],
        'trophee-personnalise-cristal' => ['19', '20', '05', '13'],
        'trophee-verre-cadeau-grave' => ['19', '20'],
    ];

    public function run(): void
    {
        foreach (self::LIENS as $slug => $numeros) {
            $produit = Product::where('en_Product_Slug', $slug)->first();
            if (! $produit) {
                continue;
            }

            if ($produit->realisations()->exists()) {
                continue;
            }

            foreach (array_slice($numeros, 0, self::MAX) as $rang => $numero) {
                $video = Realisation::where('type', 'video')
                    ->where('fichier', 'like', '%atelier-adjia-realisation-' . $numero . '.mp4')
                    ->first();
                if ($video) {
                    $produit->realisations()->attach($video->id, ['ordre' => $rang]);
                }
            }
        }
    }
}
