<?php

namespace Database\Seeders;

use App\Models\Realisation;
use Illuminate\Database\Seeder;

/**
 * Section « Photos de l'atelier et de nos fabrications » de /nos-realisations : 4 photos en tout.
 *  - retire les 4 dernières des 6 photos d'origine (équipe, sac à main 1 et 2, enseigne sac à main terminée) ; leurs fichiers
 *    restent sur le disque car d'autres pages les utilisent (config/atelier.php) ;
 *  - ajoute 2 photos extraites de vidéos de l'atelier (database/data/nouvelles_photos.json), placées avant les 2 conservées.
 * Idempotent : une photo déjà présente n'est pas recréée. Étape de déploiement placée après le contenu (qui crée les 2 photos conservées).
 */
class RealisationsAtelierSeeder extends Seeder
{
    /** Photos d'origine retirées de la section. */
    public const RETIREES = ['equipe', 'sac1', 'sac2', 'pose'];

    /** nom de fichier => [catégorie, titre, description visible à l'image] */
    private const NOUVELLES = [
        'atelier-adjia-pose-enseigne-imprimee' => ['enseignes', 'Pose d’une enseigne imprimée', "Un technicien ADJIA en tee-shirt à l'effigie de l'entreprise fixe une grande enseigne imprimée, avec un collègue en gilet de sécurité."],
        'atelier-adjia-assemblage-lettres-dorees' => ['enseignes', 'Assemblage de lettres dorées sur panneau', "Deux techniciens ADJIA en gilet de sécurité assemblent des lettres dorées sur un panneau, en extérieur."],
    ];

    public function run(): void
    {
        Realisation::where('type', 'photo')
            ->whereIn('slug', array_map(fn (string $cle) => 'realisation-adjia-photo-' . $cle, self::RETIREES))
            ->delete();

        $manifeste = collect(json_decode((string) file_get_contents(database_path('data/nouvelles_photos.json')), true) ?: [])->keyBy('nom');
        $nouvelles = [];
        foreach (self::NOUVELLES as $nom => $infos) {
            $slug = 'realisation-adjia-photo-' . str_replace('atelier-adjia-', '', $nom);
            if (! Realisation::where('slug', $slug)->exists() && $manifeste->has($nom)) {
                $nouvelles[$slug] = [$nom, $infos, $manifeste[$nom]];
            }
        }
        if ($nouvelles === []) {
            return;
        }

        // Les nouvelles photos passent devant : on décale une seule fois les photos existantes.
        Realisation::where('type', 'photo')->increment('ordre', count($nouvelles));
        $rang = 0;
        foreach ($nouvelles as $slug => [$nom, [$categorie, $titre, $description], $dimensions]) {
            Realisation::create([
                'type' => 'photo',
                'slug' => $slug,
                'titre' => 'Réalisation ADJIA : ' . $titre,
                'description' => $description,
                'fichier' => "uploaded_files/atelier/{$nom}.jpg",
                'largeur' => $dimensions['largeur'],
                'hauteur' => $dimensions['hauteur'],
                'categorie' => $categorie,
                'ordre' => ++$rang,
                'publie' => true,
            ]);
        }
    }
}
