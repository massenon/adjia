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

    public function test_le_prix_la_duree_en_toutes_lettres_et_les_bonus_sont_affiches()
    {
        $f = $this->formation(['prix' => 200000, 'duree_libelle' => '3 mois', 'bonus' => "Bonus un\nBonus deux"]);

        foreach ([route('formations.index'), route('formations.show', $f->slug)] as $url) {
            $html = $this->get($url)->assertOk()->getContent();
            $this->assertStringContainsString("200\u{00A0}000\u{00A0}FCFA", $html);
            $this->assertStringContainsString('3 mois', $html);
            $this->assertStringNotContainsString('2 jours', $html);
            $this->assertStringContainsString('Bonus deux', $html);
            $this->assertStringNotContainsString('Sur demande', strip_tags(explode('id="formations"', $html)[1] ?? ''));
        }
        $course = collect($this->jsonLd($this->get(route('formations.show', $f->slug))->getContent()))->firstWhere('@type', 'Course');
        $this->assertSame('200000', $course['offers']['price']);
        $this->assertSame('XOF', $course['offers']['priceCurrency']);
    }

    public function test_sans_prix_la_formation_est_sur_demande_et_sans_offre()
    {
        $f = $this->formation(['prix' => null]);

        foreach ([route('formations.index'), route('formations.show', $f->slug)] as $url) {
            $html = $this->get($url)->assertOk()->getContent();
            $this->assertStringContainsString('Sur demande', $html);
            $this->assertStringNotContainsString('"offers"', $html);
        }
    }

    public function test_le_seeder_publie_les_dix_modules_du_tableau_et_depublie_les_anciennes_formations()
    {
        $ancienne = $this->formation(['titre' => 'Ancienne', 'slug' => 'decoupe-fraisage-cnc', 'publie' => true]);

        $this->seed(\Database\Seeders\FormationsSeeder::class);
        $this->seed(\Database\Seeders\FormationsSeeder::class); // relançable sans doublon

        $this->assertFalse($ancienne->fresh()->publie);
        $publiees = Formation::publiees()->get();
        $this->assertCount(10, $publiees);
        $this->assertSame([200000, 150000, 120000, 120000, 100000, 200000, 180000, 220000, 450000, 90000], $publiees->pluck('prix')->all());
        $this->assertSame(['3 mois', '1 mois', '3 semaines', '3 semaines', '2 semaines', '1 mois', '3 semaines', '1 mois', '9 mois', '2 semaines'], $publiees->map->duree()->all());
        $this->assertCount(3, Formation::where('slug', 'formation-complete-adjia')->first()->faqs);
        $this->assertCount(5, Formation::lignes($publiees->first()->bonus));
    }

    public function test_les_deux_numeros_d_appel_sont_affiches_et_le_second_n_est_jamais_ecrase()
    {
        $this->seed(\Database\Seeders\FormationsSeeder::class);
        // Les réglages sont partagés aux vues au démarrage de l'application : on les relit après le seeder.
        view()->share('allsettings', allsetting());

        $html = $this->get(route('formations.index'))->assertOk()->getContent();
        $this->assertStringContainsString('+229 01 63 77 87 79', $html);
        $this->assertStringContainsString('+229 01 92 68 68 68', $html);
        $this->assertStringContainsString('tel:+2290192686868', $html);

        \App\Models\Setting::where('slug', 'call_us_2')->update(['value' => '']);
        $this->seed(\Database\Seeders\FormationsSeeder::class);
        $this->assertSame('', \App\Models\Setting::where('slug', 'call_us_2')->value('value'));    }

    public function test_le_seeder_ne_touche_ni_a_la_publication_ni_a_l_ordre_d_une_formation_existante()
    {
        $this->seed(\Database\Seeders\FormationsSeeder::class);
        $f = Formation::where('slug', 'formation-machine-cnc')->first();
        $f->update(['publie' => false, 'ordre' => 99, 'prix' => 1]);

        $this->seed(\Database\Seeders\FormationsSeeder::class);

        $f->refresh();
        $this->assertFalse($f->publie);
        $this->assertSame(99, $f->ordre);
        $this->assertSame(200000, $f->prix); // les champs du tableau officiel sont remis à jour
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
        $this->assertSame('70000', $course['offers']['price']);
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
