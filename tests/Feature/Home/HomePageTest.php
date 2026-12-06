<?php

namespace Tests\Feature\Home;

use App\Models\Faq;
use App\Models\Setting;
use Tests\Feature\Seo\SeoTestCase;

class HomePageTest extends SeoTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Setting::updateOrCreate(['slug' => 'home_trending_page'], ['value' => '8']);
    }

    private function slugsOnglet(string $html, string $id): array
    {
        $debut = strpos($html, 'id="' . $id . '" role="tabpanel"');
        $this->assertNotFalse($debut, "Onglet $id absent");
        $segment = substr($html, $debut, 80000);
        // Fin du panneau : le panneau suivant, ou la fin de la section des onglets (le dernier onglet est suivi
        // d'autres sections qui contiennent aussi des liens produit).
        $fins = array_filter([strpos($segment, 'role="tabpanel"', 60), strpos($segment, '</section>')], fn ($p) => $p !== false);
        $segment = $fins ? substr($segment, 0, min($fins)) : $segment;
        preg_match_all('#/produit/([a-z0-9-]+)"#', $segment, $m);

        return array_values(array_unique($m[1]));
    }

    public function test_les_onglets_contiennent_huit_produits_actifs_differents()
    {
        foreach (range(1, 26) as $i) {
            $this->makeProduct(['Featured_Product' => $i % 3 === 0 ? 1 : 0, 'Best_Selling' => $i % 4 === 0 ? 1 : 0, 'On_Sale' => $i % 5 === 0 ? 1 : 0]);
        }
        $inactif = $this->makeProduct(['Status' => 0, 'Featured_Product' => 1]);

        $html = $this->get('/')->assertOk()->getContent();
        $tendance = $this->slugsOnglet($html, 'hot');
        $coeur = $this->slugsOnglet($html, 'seller');
        $nouveautes = $this->slugsOnglet($html, 'arrival');

        foreach ([$tendance, $coeur, $nouveautes] as $liste) {
            $this->assertCount(8, $liste);
            $this->assertNotContains($inactif->en_Product_Slug, $liste);
        }
        $this->assertSame([], array_intersect($tendance, $coeur));
        $this->assertSame([], array_intersect($tendance, $nouveautes));
        $this->assertSame([], array_intersect($coeur, $nouveautes));
        $this->assertStringContainsString('Coups de cœur', $html);
        $this->assertStringNotContainsString('Meilleures ventes', $html);
    }

    public function test_sections_ajoutees_titre_unique_faq_json_ld_et_pas_de_fausse_promotion()
    {
        Faq::create(['question' => 'Q ?', 'answer' => 'R.', 'question_fr' => 'Question test ?', 'answer_fr' => 'Réponse test.']);

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, '<h1'));
        foreach (['Comment ça marche', 'Nos réalisations', 'Questions fréquentes', 'Découvrir les formations', 'btn-whatsapp'] as $texte) {
            $this->assertStringContainsString($texte, $html);
        }
        $this->assertContains('FAQPage', array_column($this->jsonLd($html), '@type'));
        $this->assertDoesNotMatchRegularExpression('/-\s?\d{1,2}\s?%/', strip_tags($html));
        $this->assertStringNotContainsString('js-countdown', $html);
        // Aucune section de preuve sociale sans avis publié ni témoignage.
        $this->assertStringNotContainsString('Avis de nos clients', $html);
        $this->assertStringNotContainsString('Ce que disent nos clients', $html);
        // Aucune image de mode du modèle.
        $this->assertStringNotContainsString('banner-lookbook-', $html);
        $this->assertStringNotContainsString('images/section/banner-1', $html);
    }

    public function test_les_images_ont_alt_et_title_et_les_videos_ne_sont_pas_prechargees()
    {
        $html = $this->get('/')->assertOk()->getContent();

        preg_match_all('#<img\b[^>]*>#', $html, $imgs);
        foreach ($imgs[0] as $img) {
            if (str_contains($img, 'media/') || str_contains($img, 'uploaded_files')) {
                $this->assertMatchesRegularExpression('#\balt="[^"]+"#', $img, $img);
                $this->assertMatchesRegularExpression('#\btitle="[^"]+"#', $img, $img);
            }
        }
        preg_match_all('#<video\b[^>]*>#', $html, $videos);
        foreach ($videos[0] as $video) {
            $this->assertStringContainsString('preload="none"', $video);
            $this->assertStringNotContainsString('autoplay', $video);
        }
    }

    private function realisation(array $attrs = []): \App\Models\Realisation
    {
        static $n = 0;
        $n++;

        return \App\Models\Realisation::create($attrs + [
            'type' => 'video', 'titre' => "Réalisation test $n", 'fichier' => "uploaded_files/atelier/videos/web/atelier-adjia-realisation-0$n.mp4",
            'affiche' => "uploaded_files/atelier/videos/posters/atelier-adjia-realisation-0$n.jpg", 'categorie' => 'enseignes', 'publie' => true, 'ordre' => $n,
        ]);
    }

    public function test_la_section_ils_nous_ont_fait_confiance_liste_les_clients_nommes_sans_doublon()
    {
        $this->realisation(['client_nom' => 'Imane Délices']);
        $this->realisation(['client_nom' => 'Imane Délices']);
        $this->realisation(['client_nom' => 'Queens Beauty']);
        $this->realisation(['client_nom' => 'Brouillon SA', 'publie' => false]);
        $this->realisation(); // sans nom de client : absent

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('Ils nous ont fait confiance', $html);
        $this->assertSame(1, substr_count($html, 'adjia-client-name">Imane Délices'));
        $this->assertStringContainsString('Queens Beauty', $html);
        $this->assertStringNotContainsString('Brouillon SA', $html);
        $this->assertSame(2, substr_count($html, 'class="adjia-client"'));
        $this->assertStringContainsString('#temoignages', $html);
    }

    public function test_sans_client_nomme_la_section_n_apparait_pas()
    {
        $this->realisation();

        $this->assertStringNotContainsString('Ils nous ont fait confiance', $this->get('/')->assertOk()->getContent());
    }

    public function test_le_seeder_des_clients_ne_remplit_que_les_champs_vides_et_ne_cite_aucune_personne()
    {
        $vide = \App\Models\Realisation::create(['type' => 'video', 'titre' => 'A', 'fichier' => 'uploaded_files/atelier/videos/web/atelier-adjia-realisation-02.mp4', 'categorie' => 'enseignes', 'publie' => true]);
        $saisi = \App\Models\Realisation::create(['type' => 'video', 'titre' => 'B', 'fichier' => 'uploaded_files/atelier/videos/web/atelier-adjia-realisation-03.mp4', 'categorie' => 'enseignes', 'publie' => true, 'client_nom' => 'Nom saisi en admin']);

        $this->seed(\Database\Seeders\RealisationsClientsSeeder::class);

        $this->assertSame('Imane Délices', $vide->fresh()->client_nom);
        $this->assertSame('Nom saisi en admin', $saisi->fresh()->client_nom);
        $this->assertNull($vide->fresh()->citation);
        $this->assertCount(24, \Database\Seeders\RealisationsClientsSeeder::CLIENTS);
    }
}
