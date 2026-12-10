<?php

namespace Tests\Feature\Catalog;

use App\Models\Admin\Product;
use App\Models\Realisation;
use Database\Seeders\EnseignesModelesSeeder;
use Database\Seeders\ProduitsRealisationsSeeder;
use Tests\Feature\Seo\SeoTestCase;

/** Lien produit ↔ vidéos de réalisations : relation, seeder relançable et cohérence du mapping. */
class ProduitsRealisationsTest extends SeoTestCase
{
    private function video(string $numero, array $attrs = []): Realisation
    {
        return Realisation::create($attrs + [
            'titre' => 'Réalisation ' . $numero, 'type' => 'video', 'categorie' => 'enseignes', 'publie' => true, 'ordre' => 1,
            'fichier' => 'uploaded_files/atelier/videos/atelier-adjia-realisation-' . $numero . '.mp4',
        ]);
    }

    public function test_realisations_liees_ne_renvoie_que_les_videos_publiees_dans_l_ordre()
    {
        $p = $this->makeProduct();
        $b = $this->video('02');
        $a = $this->video('03');
        $brouillon = $this->video('04', ['publie' => false]);
        $photo = $this->video('05', ['type' => 'photo']);
        $p->realisations()->attach([$b->id => ['ordre' => 2], $a->id => ['ordre' => 1], $brouillon->id => ['ordre' => 3], $photo->id => ['ordre' => 4]]);

        $this->assertSame([$a->id, $b->id], $p->fresh()->realisationsLiees()->pluck('id')->all());
        $this->assertSame($p->id, $a->produits()->first()->id);
        $this->assertCount(0, $this->makeProduct()->realisationsLiees());
    }

    public function test_supprimer_un_produit_ou_une_realisation_supprime_le_lien()
    {
        $p = $this->makeProduct();
        $v = $this->video('02');
        $p->realisations()->attach($v->id);
        $this->assertSame(1, \DB::table('product_realisation')->count());

        $v->delete();
        $this->assertSame(0, \DB::table('product_realisation')->count());
    }

    public function test_le_seeder_relie_par_numero_de_fichier_est_relancable_et_respecte_l_administration()
    {
        $p = $this->makeProduct(['en_Product_Slug' => 'trophee-verre-cadeau-grave']);
        $v19 = $this->video('19');
        $v20 = $this->video('20');
        $autre = $this->video('99');
        $this->makeProduct(['en_Product_Slug' => 'plaque-code-qr']); // produit sans vidéo correspondante

        $this->seed(ProduitsRealisationsSeeder::class);
        $this->seed(ProduitsRealisationsSeeder::class);

        $this->assertSame([$v19->id, $v20->id], $p->fresh()->realisations->pluck('id')->all());
        $this->assertCount(0, Product::where('en_Product_Slug', 'plaque-code-qr')->first()->realisations);

        // Un produit déjà relié n'est plus touché : lien retiré non recréé, ordre choisi conservé, lien ajouté conservé.
        $p->realisations()->detach($v19->id);
        $p->realisations()->updateExistingPivot($v20->id, ['ordre' => 9]);
        $p->realisations()->attach($autre->id, ['ordre' => 1]);
        $this->seed(ProduitsRealisationsSeeder::class);

        $liens = \DB::table('product_realisation')->where('product_id', $p->id)->pluck('ordre', 'realisation_id')->all();
        $this->assertSame([$v20->id => 9, $autre->id => 1], $liens);
    }

    public function test_le_seeder_ignore_un_produit_ou_une_video_absente_et_limite_a_six_videos()
    {
        $this->seed(ProduitsRealisationsSeeder::class); // aucune donnée : aucune erreur
        $this->assertSame(0, \DB::table('product_realisation')->count());

        $p = $this->makeProduct(['en_Product_Slug' => 'trophee-acrylique-sur-mesure']);
        foreach (['19', '20', '18', '05', '10', '13'] as $n) {
            $this->video($n);
        }
        $p->realisations()->attach($this->video('50')->id, ['ordre' => 0]); // lien déjà présent
        $this->seed(ProduitsRealisationsSeeder::class);

        $this->assertLessThanOrEqual(ProduitsRealisationsSeeder::MAX, $p->fresh()->realisations()->count());
    }

    public function test_le_mapping_ne_depasse_pas_six_videos_et_n_a_pas_de_doublon()
    {
        foreach (ProduitsRealisationsSeeder::LIENS as $slug => $numeros) {
            $this->assertLessThanOrEqual(ProduitsRealisationsSeeder::MAX, count($numeros), $slug);
            $this->assertSame($numeros, array_values(array_unique($numeros)), $slug);
            foreach ($numeros as $n) {
                $this->assertMatchesRegularExpression('/^\d{2}$/', $n);
                $this->assertFileExists(public_path('uploaded_files/atelier/videos/posters/atelier-adjia-realisation-' . $n . '.jpg'), $slug);
            }
        }
    }

    public function test_la_description_des_trois_enseignes_ne_dit_plus_prix_sur_demande()
    {
        foreach (EnseignesModelesSeeder::PRODUITS as $slug => $_) {
            $this->makeProduct(['en_Product_Slug' => $slug, 'fr_About' => 'Prix sur demande, devis gratuit.', 'en_About' => 'Prix sur demande, devis gratuit.']);
        }
        $this->seed(EnseignesModelesSeeder::class);

        foreach (EnseignesModelesSeeder::PRODUITS as $slug => $_) {
            $p = Product::where('en_Product_Slug', $slug)->first();
            $this->assertStringNotContainsStringIgnoringCase('prix sur demande', $p->fr_About);
            $this->assertStringContainsString('devis gratuit', $p->fr_About);
            $this->assertSame($p->fr_About, $p->en_About);
        }
    }
}
