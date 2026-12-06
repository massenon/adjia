<?php

namespace Database\Seeders;

use App\Models\Realisation;
use Illuminate\Database\Seeder;

/**
 * Importe les vidéos de la livraison de décembre 2026 (réalisations 14 à 46 : 43 à 46 en tête, puis 14 à 42), de la plus récente à la plus ancienne.
 * Fichiers et dimensions : database/data/prepare_nouveaux_medias.py et database/data/nouveaux_medias.json.
 * Les nouvelles vidéos prennent les premiers rangs (les réalisations existantes sont décalées d'autant, une seule fois).
 * Idempotent : une réalisation existante (même slug) n'est jamais modifiée, pour ne pas écraser les retouches de l'administration.
 */
class RealisationsNouveautesSeeder extends Seeder
{
    /** clé du manifeste => [catégorie, titre]. Aucun nom de client ici (voir RealisationsClientsSeeder) : citation et client restent vides. */
    private const TITRES = [
        'hlab_pose' => ['enseignes', 'Enseigne imprimée grand format, de l’atelier à la pose'],
        'pose_nuit' => ['enseignes', 'Pose de nuit d’une enseigne lumineuse sur échafaudage'],
        'perfume_house' => ['enseignes', 'Enseigne circulaire dorée rétroéclairée, installation en boutique'],
        'fusion_studio' => ['enseignes', 'Lettres en relief lumineuses, assemblage à l’atelier'],
        't25_musique' => ['trophees', 'Trophée acrylique imprimé, note de musique et drapeau'],
        't25_globe' => ['trophees', 'Trophée acrylique imprimé, globe et étoile'],
        't25_etoile' => ['trophees', 'Trophée acrylique imprimé, étoile filante'],
        't25_emballes' => ['trophees', 'Trophées acryliques emballés avant livraison'],
        't15_contour' => ['trophees', 'Trophées acryliques à contour découpé et étoiles'],
        't15_transparent' => ['trophees', 'Trophée acrylique transparent, gravure sur socle'],
        't15_etoiles' => ['trophees', 'Trophées acryliques transparents à étoile'],
        'plaque_a4' => ['trophees', 'Plaque professionnelle A4 en acrylique transparent'],
        'direction_bleu' => ['enseignes', 'Signalétique de direction découpée, plaques bleues'],
        'direction_cia' => ['enseignes', 'Plaque de direction en acrylique, bleue'],
        'plaque_nominative' => ['enseignes', 'Plaque nominative noire à texte blanc'],
        'facade_dorure' => ['enseignes', 'Enseigne de façade, lettres dorées et médaillon'],
        'lettres_lumineuses' => ['enseignes', 'Lettres 3D lumineuses en cours d’assemblage'],
        'panneau_noir_jaune' => ['enseignes', 'Panneau noir et jaune en cours de pose'],
        'interdit_fumer' => ['enseignes', 'Panneau « interdit de fumer » en acrylique'],
        'circulaire_pose' => ['enseignes', 'Enseigne circulaire rétroéclairée, de l’atelier à la pose'],
        'lettres_relief' => ['enseignes', 'Enseigne en lettres relief sur panneau'],
        'structure_metal' => ['enseignes', 'Enseigne lumineuse sur structure métallique'],
        'circulaire_led' => ['enseignes', 'Enseigne circulaire à éclairage LED'],
        'figurine_trophees' => ['trophees', 'Figurine et trophées personnalisés'],
        'circulaire_rose' => ['enseignes', 'Enseigne circulaire lumineuse à liseré rose'],
        'caisson_logo' => ['enseignes', 'Enseigne imprimée à logo lumineux'],
        'direction_rouge' => ['enseignes', 'Plaque de direction en acrylique, rouge'],
        'creuse_logo' => ['enseignes', 'Enseigne imprimée à logo creusé et éclairé'],
        'facade_doree' => ['enseignes', 'Enseigne de façade blanche à lettres dorées'],
        'direction_verte' => ['enseignes', 'Plaque de direction en acrylique, verte'],
        'drapeau_gobelet' => ['enseignes', 'Enseigne drapeau double face en forme de gobelet'],
        'figurines' => ['decoration', 'Figurines personnalisées en acrylique sur socle gravé'],
        'drapeau_sandwich' => ['enseignes', 'Enseigne drapeau double face en forme de sandwich'],
    ];

    public function run(): void
    {
        $manifeste = json_decode((string) file_get_contents(database_path('data/nouveaux_medias.json')), true) ?: [];
        $nouvelles = array_values(array_filter($manifeste, fn (array $m) => ! Realisation::where('slug', $this->slug($m['numero']))->exists()));

        if ($nouvelles === []) {
            return;
        }

        Realisation::query()->increment('ordre', count($nouvelles));
        foreach ($nouvelles as $rang => $m) {
            [$categorie, $titre] = self::TITRES[$m['cle']];
            $nom = sprintf('atelier-adjia-realisation-%02d', $m['numero']);
            Realisation::create([
                'type' => 'video',
                'slug' => $this->slug($m['numero']),
                'titre' => 'Réalisation ADJIA : ' . $titre,
                'fichier' => "uploaded_files/atelier/videos/web/{$nom}.mp4",
                'affiche' => "uploaded_files/atelier/videos/posters/{$nom}.jpg",
                'largeur' => $m['largeur'],
                'hauteur' => $m['hauteur'],
                'categorie' => $categorie,
                'ordre' => $rang + 1,
                'publie' => true,
            ]);
        }
    }

    private function slug(int $numero): string
    {
        return sprintf('realisation-adjia-video-%02d', $numero);
    }
}
