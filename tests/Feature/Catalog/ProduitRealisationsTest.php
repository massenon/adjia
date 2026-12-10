<?php

namespace Tests\Feature\Catalog;

use App\Http\Controllers\Admin\ProductController;
use App\Models\Realisation;
use Illuminate\Support\Facades\Blade;
use Tests\Feature\Seo\SeoTestCase;

/** Section « Nos réalisations » des fiches produit : vidéos publiées liées au produit, et leur sélection dans l'administration. */
class ProduitRealisationsTest extends SeoTestCase
{
    private function realisation(array $a = []): Realisation
    {
        return Realisation::create($a + [
            'type' => 'video', 'titre' => 'Vidéo liée ' . uniqid(), 'fichier' => 'uploaded_files/atelier/videos/web/atelier-adjia-realisation-04.mp4',
            'affiche' => 'uploaded_files/atelier/videos/posters/atelier-adjia-realisation-04.jpg', 'largeur' => 480, 'hauteur' => 848,
            'categorie' => 'enseignes', 'publie' => true, 'ordre' => 1,
        ]);
    }

    public function test_la_fiche_affiche_les_videos_publiees_liees_dans_l_ordre_et_ignore_les_autres()
    {
        $p = $this->makeProduct();
        $b = $this->realisation(['titre' => 'Vidéo B liée']);
        $a = $this->realisation(['titre' => 'Vidéo A liée']);
        $brouillon = $this->realisation(['titre' => 'Vidéo brouillon', 'publie' => false]);
        $photo = $this->realisation(['titre' => 'Photo liée', 'type' => 'photo', 'fichier' => 'uploaded_files/atelier/photo.jpg', 'affiche' => null]);
        $nonLiee = $this->realisation(['titre' => 'Vidéo non liée']);
        $p->realisations()->sync([$a->id => ['ordre' => 1], $b->id => ['ordre' => 2], $brouillon->id => ['ordre' => 3], $photo->id => ['ordre' => 4]]);

        $html = $this->get(route('single.product', $p->en_Product_Slug))->assertOk()->getContent();

        $this->assertStringContainsString('id="realisations-produit"', $html);
        $this->assertStringContainsString('aria-labelledby="product-real-title"', $html);
        $this->assertSame(2, substr_count($html, '<video '));
        $this->assertSame(2, substr_count($html, 'preload="none"'));
        $this->assertStringNotContainsString('autoplay', $html);
        $this->assertLessThan(strpos($html, 'Vidéo B liée'), strpos($html, 'Vidéo A liée'));
        foreach (['Vidéo brouillon', 'Photo liée', 'Vidéo non liée'] as $absent) {
            $this->assertStringNotContainsString($absent, $html);
        }
        $this->assertStringContainsString(route('realisations.index'), $html);
        $this->assertSame(2, substr_count($html, '"@type":"VideoObject"'));
    }

    public function test_un_produit_sans_realisation_liee_n_a_pas_de_section()
    {
        $p = $this->makeProduct();
        $this->realisation(['titre' => 'Vidéo non liée']);

        $html = $this->get(route('single.product', $p->en_Product_Slug))->assertOk()->getContent();

        $this->assertStringNotContainsString('realisations-produit', $html);
        $this->assertStringNotContainsString('<video ', $html);
        $this->assertStringNotContainsString('VideoObject', $html);
        $this->assertStringNotContainsString('showcase.css', $html);
    }

    public function test_la_fiche_charge_les_realisations_en_une_seule_requete()
    {
        $p = $this->makeProduct();
        foreach (range(1, 4) as $i) {
            $p->realisations()->attach($this->realisation()->id, ['ordre' => $i]);
        }

        \DB::flushQueryLog();
        \DB::enableQueryLog();
        $this->get(route('single.product', $p->en_Product_Slug))->assertOk();
        $requetes = collect(\DB::getQueryLog())->pluck('query')->filter(fn ($q) => str_contains($q, '"realisations"') || str_contains($q, '`realisations`'));

        $this->assertCount(1, $requetes);
    }

    public function test_l_administration_enregistre_les_realisations_associees_et_ne_touche_a_rien_sans_la_liste()
    {
        $p = $this->makeProduct();
        $a = $this->realisation();
        $b = $this->realisation();
        $brouillon = $this->realisation(['publie' => false]);
        $photo = $this->realisation(['type' => 'photo', 'fichier' => 'uploaded_files/atelier/photo.jpg', 'affiche' => null]);

        $sync = new \ReflectionMethod(ProductController::class, 'syncRealisations');
        $sync->setAccessible(true);
        $controller = app(ProductController::class);

        $sync->invoke($controller, $p, ['realisations_submitted' => '1', 'realisations' => [(string) $b->id, (string) $a->id, (string) $photo->id]]);
        $this->assertSame([$b->id, $a->id], $p->realisations()->pluck('realisations.id')->all()); // photos refusées, ordre de la liste conservé

        $sync->invoke($controller, $p, ['en_product_name' => 'autre formulaire']); // liste absente (autres types de produit) : inchangé
        $this->assertCount(2, $p->realisations()->get());

        $sync->invoke($controller, $p, ['realisations_submitted' => '1']); // liste vidée volontairement
        $this->assertCount(0, $p->realisations()->get());
        $this->assertTrue($brouillon->exists);
    }

    public function test_le_formulaire_admin_propose_les_videos_publiees_par_categorie_et_preselectionne_les_liees()
    {
        $liee = $this->realisation(['titre' => 'Vidéo enseigne liée', 'categorie' => 'enseignes']);
        $autre = $this->realisation(['titre' => 'Vidéo trophée', 'categorie' => 'trophees']);
        $this->realisation(['titre' => 'Vidéo brouillon admin', 'publie' => false]);
        $dispo = Realisation::where('type', 'video')->where('publie', true)->orderBy('categorie')->get(['id', 'titre', 'categorie']);

        $html = Blade::render("@include('admin.pages.product.partials.realisations_select', ['selected' => [\$liee], 'realisationsDisponibles' => \$dispo])", ['liee' => $liee->id, 'dispo' => $dispo]);

        $this->assertStringContainsString('name="realisations[]"', $html);
        $this->assertStringContainsString('name="realisations_submitted"', $html);
        $this->assertStringContainsString('optgroup label="Enseignes"', $html);
        $this->assertStringContainsString('optgroup label="Trophées et plaques"', $html);
        $this->assertMatchesRegularExpression('/value="' . $liee->id . '"\s+selected>Vidéo enseigne liée/', $html);
        $this->assertDoesNotMatchRegularExpression('/value="' . $autre->id . '"\s+selected/', $html);
        $this->assertStringNotContainsString('Vidéo brouillon admin', $html);
    }
}
