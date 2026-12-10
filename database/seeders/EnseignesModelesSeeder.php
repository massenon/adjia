<?php

namespace Database\Seeders;

use App\Models\Admin\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

/**
 * Les trois enseignes extérieures du catalogue :
 *  - prix de départ affiché « À partir de N FCFA » (colonne prix_a_partir_de ; le produit reste « sur demande », donc sans achat en ligne) ;
 *  - galerie de 5 images : photos de vraies réalisations ADJIA en tête (images extraites des vidéos de l'atelier), puis les images déjà en place.
 * Relançable. Les images sont copiées depuis public/uploaded_files/atelier/videos/posters vers public/uploaded_files/product_image
 * (dossiers non versionnés : les posters doivent être sur le serveur, ce qui est déjà le cas avec les vidéos de réalisations).
 * Une photo source absente est ignorée sans erreur ; si aucune nouvelle photo n'est disponible, la galerie du produit n'est pas modifiée.
 */
class EnseignesModelesSeeder extends Seeder
{
    private const POSTERS = 'uploaded_files/atelier/videos/posters/atelier-adjia-realisation-';

    private const DOSSIER = 'uploaded_files/product_image/';

    /**
     * slug => [prix de départ, [numéro de poster de réalisation, ...], [images déjà en place à conserver, dans l'ordre]]
     * Les nouvelles images passent en premier ; la galerie est limitée à 5 images.
     */
    public const PRODUITS = [
        'enseigne-exterieure-lumineuse-3d' => [200000, ['25', '31'], ['lumineuse-3d-v1', 'lumineuse-3d-1', 'lumineuse-3d-3']],
        'enseigne-exterieure-creusee-lumineuse' => [170000, ['04', '34', '32', '45'], ['creusee-lumineuse-1']],
        'enseigne-exterieure-3d-non-lumineuse' => [150000, ['30', '38', '06'], ['3d-non-lumineuse-1', '3d-non-lumineuse-2']],
    ];

    /** Descriptions : le prix de départ est affiché à part (« À partir de N FCFA »), le texte ne dit plus « prix sur demande ». */
    public const DESCRIPTIONS = [
        'enseigne-exterieure-lumineuse-3d' => 'Enseigne extérieure lumineuse en 3D pour façade de commerce, fabriquée sur mesure par ADJIA. Prix de départ sur la fiche, devis gratuit.',
        'enseigne-exterieure-creusee-lumineuse' => 'Enseigne extérieure creusée lumineuse sur mesure, fabriquée à Abomey-Calavi. Prix de départ indiqué sur la fiche, devis gratuit sur WhatsApp.',
        'enseigne-exterieure-3d-non-lumineuse' => 'Enseigne extérieure en 3D non lumineuse, lettres en relief pour façade, fabriquée sur mesure par ADJIA. Prix de départ indiqué sur la fiche, devis gratuit.',
    ];

    public function run(): void
    {
        foreach (self::PRODUITS as $slug => [$prix, $posters, $gardees]) {
            $produit = Product::where('en_Product_Slug', $slug)->first();
            if (! $produit) {
                continue;
            }

            $produit->prix_a_partir_de = $prix;
            $produit->fr_About = $produit->en_About = self::DESCRIPTIONS[$slug];

            $nouvelles = [];
            foreach ($posters as $i => $numero) {
                $source = public_path(self::POSTERS . $numero . '.jpg');
                $fichier = $slug . '-modele-' . ($i + 1) . '.jpg';
                if (File::exists($source)) {
                    File::ensureDirectoryExists(public_path(self::DOSSIER));
                    File::copy($source, public_path(self::DOSSIER . $fichier));
                    $nouvelles[] = $fichier;
                }
            }

            if ($nouvelles !== []) {
                $existantes = array_filter(array_map(
                    fn (string $fin) => 'enseigne-exterieure-' . $fin . '.jpg',
                    $gardees
                ), fn (string $f) => File::exists(public_path(self::DOSSIER . $f)));
                $galerie = array_slice(array_values(array_unique(array_merge($nouvelles, $existantes))), 0, 5);
                foreach (['Primary_Image', 'Image2', 'Image3', 'Image4', 'Image5'] as $n => $colonne) {
                    $produit->{$colonne} = $galerie[$n] ?? null;
                }
            }

            $produit->save();
        }
    }
}
