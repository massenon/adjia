<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Met à jour les 12 catégories de la collection « Décoration 3D personnalisée » (par identifiant, créées si absentes, toutes actives : idempotent) :
 * noms et slugs français, descriptions rédigées et visuel (public/uploaded_files/category/categorie_adjia_0X.jpg).
 * Les colonnes fr_ de production contenaient de l'anglais : elles reprennent désormais le français.
 */
class AdjiaCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            1 => ['Décoration 3D personnalisée', 'decoration-3d-personnalisee', 'categorie_adjia_03.jpg', 'Des pièces uniques en relief, créées à partir de vos photos et de vos idées pour sublimer votre intérieur avec style et originalité.'],
            5 => ['Horloge murale personnalisée', 'horloge-murale-personnalisee', 'categorie_adjia_07.jpg', 'Alliez fonctionnalité et design : une horloge murale à votre image, découpée et personnalisée pour habiller votre espace avec élégance.'],
            6 => ['Pochette personnalisée', 'pochette-personnalisee', 'categorie_adjia_06.jpg', 'Exprimez votre créativité avec des coques et pochettes personnalisées, pratiques et élégantes, qui signent votre style au quotidien.'],
            7 => ['Porte-clés personnalisés', 'porte-cles-personnalises', 'categorie_adjia_05.jpg', 'Originaux et durables, nos porte-clés se gravent à votre nom ou à votre photo : le cadeau idéal, ou la touche personnelle de vos clés.'],
            8 => ['Enseigne intérieure et extérieure', 'enseigne-interieure-exterieure', 'categorie_adjia_04.jpg', 'Captez le regard avec des enseignes sur mesure, lumineuses ou non, pour l’intérieur comme pour l’extérieur : elles donnent vie à votre marque.'],
            9 => ['Photos et calendriers de table', 'photos-calendriers-de-table', 'categorie_adjia_05.jpg', 'Immortalisez vos souvenirs avec des photos et calendriers de table personnalisés, des cadeaux uniques qui égayent le bureau toute l’année.'],
            11 => ['Décoration murale personnalisée', 'decoration-murale-personnalisee', 'categorie_adjia_02.jpg', 'Transformez vos murs avec des pièces découpées sur mesure qui reflètent votre personnalité et subliment votre intérieur.'],
            12 => ['Cadre couple personnalisé', 'cadre-couple-personnalise', 'categorie_adjia_08.jpg', 'Célébrez l’amour avec un cadre couple personnalisé : un cadeau romantique et unique pour immortaliser vos plus beaux moments à deux.'],
            13 => ['Tableau personnalisé', 'tableau-personnalise', 'categorie_adjia_08.jpg', 'Créez une œuvre d’art unique qui reflète votre style et transforme votre espace en galerie privée, en 2D comme en 3D.'],
            14 => ['Lumière LED personnalisée', 'lumiere-led-personnalisee', 'categorie_adjia_04.jpg', 'Illuminez votre intérieur avec style : une lumière LED sur mesure pour créer une ambiance chaleureuse dans chaque pièce.'],
            15 => ['Cadre calendrier personnalisé', 'cadre-calendrier-personnalise', 'categorie_adjia_05.jpg', 'Organisez-vous avec élégance : nos cadres calendriers personnalisés allient praticité et design pour sublimer votre espace de travail.'],
            16 => ['Trophées personnalisés', 'trophees-personnalises', 'categorie_adjia_01.jpg', 'Récompensez et reconnaissez avec des trophées sur mesure en verre, cristal, acrylique ou bois, fabriqués dans des matériaux de qualité.'],
        ];

        // Marques (occasions cadeaux) : les colonnes fr_ de production contenaient de l'anglais
        DB::statement('UPDATE brands SET fr_BrandName = en_BrandName, fr_BrandSlug = en_BrandSlug');

        foreach ($categories as $id => [$name, $slug, $image, $description]) {
            DB::table('categories')->updateOrInsert(['id' => $id], [
                'en_Category_Name' => $name,
                'fr_Category_Name' => $name,
                'en_Category_Slug' => $slug,
                'fr_Category_Slug' => $slug,
                'Category_Icon' => $image,
                'en_Description' => $description,
                'fr_Description' => $description,
                'Status' => 1,
                'updated_at' => now(),
            ]);
        }
    }
}
