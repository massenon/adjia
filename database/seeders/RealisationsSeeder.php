<?php

namespace Database\Seeders;

use App\Models\Realisation;
use Illuminate\Database\Seeder;

/**
 * Importe les 13 vidéos et 6 photos d'atelier fournies par le client comme « Réalisation ADJIA ».
 * Aucune citation ni nom de client : ces champs restent vides et se complètent dans l'administration.
 * Idempotent : une réalisation existante (même slug) n'est jamais modifiée, pour ne pas écraser les retouches de l'admin.
 */
class RealisationsSeeder extends Seeder
{
    /** numéro de vidéo => [catégorie, titre, description, largeur, hauteur] (dimensions des versions web). */
    private const VIDEOS = [
        '01' => ['autres', 'Kakémono imprimé', "Kakémono imprimé grand format présenté dans l'atelier ADJIA.", 464, 832],
        '02' => ['enseignes', 'Enseigne lumineuse en lettres découpées', null, 576, 1024],
        '03' => ['enseignes', 'Enseigne imprimée grand format', null, 576, 1024],
        '04' => ['enseignes', 'Enseigne circulaire rétroéclairée', null, 480, 848],
        '05' => ['trophees', 'Trophée acrylique personnalisé', null, 720, 1280],
        '06' => ['enseignes', 'Enseigne drapeau double face', null, 464, 832],
        '07' => ['trophees', 'Plaque acrylique transparente', null, 480, 848],
        '08' => ['enseignes', 'Enseigne noire imprimée UV', null, 480, 848],
        '09' => ['autres', 'Kakémono imprimé (seconde vue)', "Seconde vue du kakémono imprimé grand format présenté dans l'atelier ADJIA.", 464, 832],
        '10' => ['trophees', 'Trophées de festival', null, 464, 832],
        '11' => ['enseignes', 'Enseigne de façade', null, 480, 848],
        '12' => ['trophees', 'Plaque professionnelle en acrylique', null, 464, 832],
        '13' => ['trophees', 'Trophée en forme de clé de sol', null, 464, 832],
    ];

    /** clé config/atelier.php => [catégorie, titre] */
    private const PHOTOS = [
        'lettres' => ['enseignes', 'Assemblage de lettres en acrylique'],
        'decoupe' => ['enseignes', 'Découpe et assemblage d’une enseigne lumineuse'],
        'equipe' => ['autres', 'L’équipe ADJIA au travail sur une enseigne'],
        'sac1' => ['decoration', 'Fabrication d’une enseigne décorée d’un sac à main (1)'],
        'sac2' => ['decoration', 'Fabrication d’une enseigne décorée d’un sac à main (2)'],
        'pose' => ['enseignes', 'Enseigne en forme de sac à main terminée'],
    ];

    public function run(): void
    {
        $ordre = 0;
        foreach (self::VIDEOS as $n => [$categorie, $titre, $description, $largeur, $hauteur]) {
            $config = config('atelier.videos.' . $n);
            $this->creer([
                'type' => 'video',
                'slug' => 'realisation-adjia-video-' . $n,
                'titre' => 'Réalisation ADJIA : ' . $titre,
                'description' => $description ?? ($config['description'] ?? null),
                'fichier' => 'uploaded_files/atelier/videos/web/atelier-adjia-realisation-' . $n . '.mp4',
                'affiche' => 'uploaded_files/atelier/videos/posters/atelier-adjia-realisation-' . $n . '.jpg',
                'largeur' => $largeur,
                'hauteur' => $hauteur,
                'categorie' => $categorie,
                'ordre' => ++$ordre,
            ]);
        }
        foreach (self::PHOTOS as $cle => [$categorie, $titre]) {
            $photo = config('atelier.photos.' . $cle);
            $this->creer([
                'type' => 'photo',
                'slug' => 'realisation-adjia-photo-' . $cle,
                'titre' => 'Réalisation ADJIA : ' . $titre,
                'description' => $photo['alt'],
                'fichier' => $photo['path'],
                'largeur' => $photo['width'],
                'hauteur' => $photo['height'],
                'categorie' => $categorie,
                'ordre' => ++$ordre,
            ]);
        }
    }

    private function creer(array $donnees): void
    {
        $realisation = Realisation::firstOrNew(['slug' => $donnees['slug']]);
        if (! $realisation->exists) {
            $realisation->fill($donnees + ['publie' => true])->save();
        }
    }
}
