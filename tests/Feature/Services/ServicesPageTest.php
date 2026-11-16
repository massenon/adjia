<?php

namespace Tests\Feature\Services;

use App\Models\Admin\Category;
use App\Models\Faq;
use Tests\Feature\Seo\SeoTestCase;

class ServicesPageTest extends SeoTestCase
{
    public function test_la_page_services_conserve_les_ancres_et_ouvre_la_modale_de_devis()
    {
        $html = $this->get(route('services'))->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, '<h1'));
        foreach (['impression', 'impression-a-la-demande', 'decoupe-laser-co2', 'decoupe-cnc', 'gravure-marquage'] as $ancre) {
            $this->assertStringContainsString('id="' . $ancre . '"', $html);
            $this->assertStringContainsString('data-quote-service="' . $ancre . '"', $html);
        }
        $this->assertStringContainsString('data-quote-open', $html);
        $this->assertStringContainsString('Comment ça marche', $html);
        $this->assertStringContainsString('Matériaux travaillés', $html);
    }

    public function test_les_chiffres_viennent_de_la_base()
    {
        Category::unguarded(fn () => Category::create(['en_Category_Name' => 'A', 'fr_Category_Name' => 'A', 'en_Category_Slug' => 'a-svc', 'fr_Category_Slug' => 'a-svc', 'Status' => 1]));
        $attendu = Category::where('Status', 1)->count();

        $html = $this->get(route('services'))->assertOk()->getContent();

        $this->assertMatchesRegularExpression('#<strong>5</strong>services#', $html);
        $this->assertMatchesRegularExpression('#<strong>' . $attendu . '</strong>catégories de produits#', $html);
    }

    public function test_faq_et_donnees_structurees()
    {
        Faq::create(['question' => 'Q test ?', 'answer' => 'R test.', 'question_fr' => 'Question de test ?', 'answer_fr' => 'Réponse de test.']);

        $html = $this->get(route('services'))->assertOk()->getContent();

        $this->assertStringContainsString('Question de test ?', $html);
        $types = collect($this->jsonLd($html))->pluck('@type')->all();
        $this->assertContains('FAQPage', $types);
        $this->assertContains('ItemList', $types);
        $this->assertContains('BreadcrumbList', $types);
        preg_match_all('#<img [^>]*>#', $html, $imgs);
        foreach ($imgs[0] as $img) {
            $this->assertMatchesRegularExpression('#\salt="[^"]+"#', $img);
            $this->assertMatchesRegularExpression('#\stitle="[^"]+"#', $img);
        }
    }
}
