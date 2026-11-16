<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Catégories de la collection « Décoration 3D personnalisée » ADJIA (idempotent, clé = slug).
 * Les visuels viennent de public/uploaded_files/category (categorie_adjia_01..08).
 * Les fiches produit réelles proviennent de la base de production (import à part).
 */
class AdjiaCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['Horloge murale personnalisée', 'horloge-murale-personnalisee', 'Alliez fonctionnalité et design : une horloge murale à votre image, gravée ou imprimée sur mesure pour habiller votre espace avec élégance.'],
            ['Pochette personnalisée', 'pochette-personnalisee', 'Exprimez votre créativité avec des pochettes personnalisées, pratiques et élégantes, qui signent votre style au quotidien.'],
            ['Porte-clés personnalisés', 'porte-cles-personnalises', 'Originaux et durables, nos porte-clés se gravent à votre nom ou à votre logo : le cadeau idéal, ou la touche personnelle de vos clés.'],
            ['Enseigne intérieure et extérieure', 'enseigne-interieure-exterieure', 'Captez le regard avec des enseignes sur mesure, conçues pour l’intérieur comme pour l’extérieur, qui donnent vie à votre marque.'],
            ['Photos et calendriers de table', 'photos-calendriers-de-table', 'Immortalisez vos souvenirs avec des photos et calendriers de table personnalisés, des cadeaux uniques qui égayent le bureau toute l’année.'],
            ['Décoration murale personnalisée', 'decoration-murale-personnalisee', 'Transformez vos murs avec des pièces uniques qui reflètent votre personnalité et subliment votre intérieur.'],
            ['Cadre couple personnalisé', 'cadre-couple-personnalise', 'Célébrez l’amour avec un cadre couple personnalisé : un cadeau romantique et unique pour immortaliser vos plus beaux moments à deux.'],
            ['Tableau personnalisé', 'tableau-personnalise', 'Créez une œuvre d’art unique qui reflète votre style et transforme votre espace en galerie privée, en 2D comme en 3D.'],
            ['Lumière LED personnalisée', 'lumiere-led-personnalisee', 'Illuminez votre intérieur avec style : une lumière LED sur mesure pour créer une ambiance chaleureuse dans chaque pièce.'],
            ['Cadre calendrier personnalisé', 'cadre-calendrier-personnalise', 'Organisez-vous avec élégance : nos cadres calendriers personnalisés allient praticité et design pour sublimer votre espace de travail.'],
            ['Trophées personnalisés', 'trophees-personnalises', 'Récompensez et reconnaissez avec des trophées sur mesure en plexiglass, bois ou verre, fabriqués dans des matériaux de qualité.'],
        ];

        foreach ($categories as $i => [$name, $slug, $description]) {
            $image = sprintf('categorie_adjia_%02d.jpg', ($i % 8) + 1);
            DB::table('categories')->updateOrInsert(
                ['en_Category_Slug' => $slug],
                [
                    'en_Category_Name' => $name,
                    'fr_Category_Name' => $name,
                    'fr_Category_Slug' => $slug,
                    'Category_Icon' => $image,
                    'en_Description' => $description,
                    'fr_Description' => $description,
                    'Status' => 1,
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
        }
    }
}
