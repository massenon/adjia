<?php

namespace Tests\Feature\Catalog;

use App\Models\Admin\Category;
use App\Models\Admin\Product;
use Database\Seeders\EnseignesModelesSeeder;
use Illuminate\Support\Facades\Blade;
use Tests\Feature\Seo\SeoTestCase;

/** Prix de départ « À partir de », délais de livraison par famille et galerie des trois enseignes extérieures. */
class EnseignesModelesTest extends SeoTestCase
{
    private function categorie(string $nom): Category
    {
        return Category::unguarded(fn () => Category::create([
            'en_Category_Name' => $nom, 'fr_Category_Name' => $nom,
            'en_Category_Slug' => str($nom)->slug() . uniqid(), 'fr_Category_Slug' => str($nom)->slug() . uniqid(), 'Status' => 1,
        ]));
    }

    public function test_le_delai_est_de_7_a_14_jours_pour_les_enseignes_et_de_2_a_5_jours_pour_les_autres()
    {
        $enseignes = $this->makeProduct(['Category_Id' => $this->categorie('Enseigne intérieure et extérieure')->id, 'en_Product_Slug' => 'autre-chose']);
        $parSlug = $this->makeProduct(['Category_Id' => $this->categorie('Divers')->id, 'en_Product_Slug' => 'enseigne-exterieure-test']);
        $trophee = $this->makeProduct(['Category_Id' => $this->categorie('Trophées personnalisés')->id, 'en_Product_Slug' => 'trophee-test']);

        $this->assertSame('7 à 14 jours', $enseignes->fresh()->deliveryEstimate());
        $this->assertSame('7 à 14 jours', $parSlug->fresh()->deliveryEstimate());
        $this->assertSame('2 à 5 jours', $trophee->fresh()->deliveryEstimate());
    }

    public function test_le_prix_de_depart_est_affiche_sans_rendre_le_produit_achetable()
    {
        $p = $this->makeProduct(['Price' => 0, 'Discount_Price' => 0, 'prix_a_partir_de' => 200000]);

        $this->assertTrue($p->isOnRequest());
        $this->assertTrue($p->hasStartingPrice());
        $this->assertSame('À partir de 200 000 FCFA', preg_replace('/[\s\x{00A0}\x{202F}]+/u', ' ', (string) $p->startingPriceLabel()));
        $this->assertSame('200000', $p->startingPriceOffer()['lowPrice']);
        $this->assertSame('XOF', $p->startingPriceOffer()['priceCurrency']);

        $html = Blade::render('<x-front.product-price :product="$p" />', ['p' => $p]);
        $this->assertStringContainsString('À partir de', $html);
        $this->assertStringContainsString('200', $html);
        $this->assertStringNotContainsString('Sur demande', $html);
    }

    public function test_sans_prix_de_depart_le_composant_affiche_sur_demande_ou_le_prix_ferme()
    {
        $demande = $this->makeProduct(['Price' => 0, 'Discount_Price' => 0]);
        $ferme = $this->makeProduct(['Price' => 25000, 'Discount_Price' => 25000]);

        $this->assertNull($demande->startingPriceLabel());
        $this->assertNull($demande->startingPriceOffer());
        $this->assertStringContainsString('Sur demande', Blade::render('<x-front.product-price :product="$p" />', ['p' => $demande]));
        $html = Blade::render('<x-front.product-price :product="$p" />', ['p' => $ferme]);
        $this->assertStringContainsString('25', $html);
        $this->assertStringNotContainsString('À partir de', $html);
    }

    public function test_le_seeder_renseigne_les_prix_de_depart_et_place_les_photos_de_realisations_en_tete()
    {
        foreach (array_keys(EnseignesModelesSeeder::PRODUITS) as $slug) {
            $this->makeProduct(['Price' => 0, 'Discount_Price' => 0, 'en_Product_Slug' => $slug, 'fr_Product_Slug' => $slug, 'Primary_Image' => 'ancienne.jpg']);
        }

        $this->seed(EnseignesModelesSeeder::class);
        $this->seed(EnseignesModelesSeeder::class); // relançable

        $attendus = ['enseigne-exterieure-lumineuse-3d' => 200000, 'enseigne-exterieure-creusee-lumineuse' => 170000, 'enseigne-exterieure-3d-non-lumineuse' => 150000];
        foreach ($attendus as $slug => $prix) {
            $p = Product::where('en_Product_Slug', $slug)->first();
            $this->assertSame($prix, (int) $p->prix_a_partir_de, $slug);
            $this->assertTrue($p->isOnRequest(), $slug);
            if (file_exists(public_path('uploaded_files/atelier/videos/posters/atelier-adjia-realisation-25.jpg'))) {
                $this->assertSame($slug . '-modele-1.jpg', $p->Primary_Image, $slug);
                $this->assertFileExists(public_path('uploaded_files/product_image/' . $p->Primary_Image));
                $images = array_filter([$p->Primary_Image, $p->Image2, $p->Image3, $p->Image4, $p->Image5]);
                $this->assertSame($images, array_unique($images), "doublon dans $slug");
            }
        }
    }
}
