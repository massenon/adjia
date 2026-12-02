<?php

namespace Tests\Feature\Formations;

use App\Models\Formation;
use Illuminate\Support\Facades\Cache;
use Tests\Feature\Seo\SeoTestCase;

class FormationsPublicTest extends SeoTestCase
{
    private function formation(array $attrs = []): Formation
    {
        return Formation::create($attrs + [
            'titre' => 'Découpe laser test', 'resume' => 'Résumé de test.', 'objectifs' => "Objectif un\nObjectif deux",
            'programme' => "Jour 1 : bases\nJour 2 : pratique", 'niveau' => 'initiation', 'duree_jours' => 2, 'duree_heures' => 12,
            'effectif_max' => 6, 'prix' => 70000, 'lieu' => 'Atelier ADJIA, Abomey-Calavi', 'publie' => true, 'ordre' => 1,
        ]);
    }

    public function test_sans_formation_publiee_la_page_affiche_les_themes_generiques_sans_prix_ni_course()
    {
        $this->formation(['titre' => 'Brouillon secret', 'publie' => false]);

        $html = $this->get(route('formations.index'))->assertOk()->getContent();

        $this->assertStringNotContainsString('Brouillon secret', $html);
        $this->assertStringContainsString('Demander le programme', $html);
        $types = array_column($this->jsonLd($html), '@type');
        $this->assertContains('WebPage', $types);
        $this->assertContains('BreadcrumbList', $types);
        $this->assertNotContains('Course', $types);
        $this->assertSame(1, substr_count($html, '<h1'));
    }

    public function test_aucun_prix_n_est_affiche_meme_si_un_prix_interne_existe()
    {
        $f = $this->formation(['prix' => 70000]);

        foreach ([route('formations.index'), route('formations.show', $f->slug)] as $url) {
            $html = $this->get($url)->assertOk()->getContent();
            $this->assertStringContainsString('Sur demande', $html);
            $this->assertStringNotContainsString('70 000', $html);
            $this->assertStringNotContainsString('70000', $html);
            $this->assertStringNotContainsString('"offers"', $html);
        }
    }

    public function test_les_formations_publiees_sont_affichees_avec_json_ld_course()
    {
        $f = $this->formation();
        $this->formation(['titre' => 'Autre brouillon', 'publie' => false]);

        $html = $this->get(route('formations.index'))->assertOk()->getContent();

        $this->assertStringContainsString('Découpe laser test', $html);
        $this->assertStringNotContainsString('Autre brouillon', $html);
        $course = collect($this->jsonLd($html))->firstWhere('@type', 'Course');
        $this->assertSame('Découpe laser test', $course['name']);
        $this->assertArrayNotHasKey('offers', $course);
        $this->assertStringContainsString(route('formations.show', $f->slug), $html);
    }

    public function test_la_fiche_affiche_programme_sessions_et_formulaire_et_refuse_un_brouillon()
    {
        $f = $this->formation();
        $ouverte = $f->sessions()->create(['date_debut' => now()->addDays(10)->toDateString(), 'places' => 4, 'statut' => 'ouverte']);
        $annulee = $f->sessions()->create(['date_debut' => now()->addDays(20)->toDateString(), 'places' => 4, 'statut' => 'annulee']);
        $f->faqs()->create(['question' => 'Question de test ?', 'reponse' => 'Réponse de test.', 'ordre' => 1]);
        $brouillon = $this->formation(['titre' => 'Hors ligne', 'slug' => 'hors-ligne', 'publie' => false]);

        $html = $this->get(route('formations.show', $f->slug))->assertOk()->getContent();
        $this->assertStringContainsString('Jour 2 : pratique', $html);
        $this->assertStringContainsString('name="website"', $html);
        $this->assertStringContainsString('value="' . $ouverte->id . '"', $html);
        $this->assertStringNotContainsString('value="' . $annulee->id . '"', $html);
        $types = array_column($this->jsonLd($html), '@type');
        $this->assertContains('Course', $types);
        $this->assertContains('FAQPage', $types);

        $this->get(route('formations.show', $brouillon->slug))->assertNotFound();
    }

    public function test_le_sitemap_contient_formations()
    {
        $pub = $this->formation();
        $brouillon = $this->formation(['titre' => 'Brouillon sitemap', 'publie' => false]);
        Cache::forget('seo.sitemap');

        $xml = $this->get('/sitemap.xml')->getContent();
        $this->assertStringContainsString(route('formations.index'), $xml);
        $this->assertStringContainsString(route('formations.show', $pub->slug), $xml);
        $this->assertStringNotContainsString(route('formations.show', $brouillon->slug), $xml);
    }
}
