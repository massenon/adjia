<?php

namespace Tests\Feature\Seo;

class SitemapTest extends SeoTestCase
{
    public function test_le_sitemap_liste_uniquement_les_produits_actifs_avec_lastmod()
    {
        $actif = $this->makeProduct();
        $inactif = $this->makeProduct(['Status' => 0]);

        $response = $this->get('/sitemap.xml')->assertOk();
        $this->assertStringStartsWith('application/xml', $response->headers->get('Content-Type'));

        $xml = simplexml_load_string($response->getContent());
        $this->assertNotFalse($xml, 'Le sitemap doit être un XML valide.');
        $locs = [];
        foreach ($xml->url as $url) {
            $locs[(string) $url->loc] = (string) $url->lastmod;
        }

        $this->assertArrayHasKey(route('single.product', $actif->en_Product_Slug), $locs);
        $this->assertArrayNotHasKey(route('single.product', $inactif->en_Product_Slug), $locs);
        $this->assertArrayHasKey(route('category.product', \App\Models\Admin\Category::findOrFail($actif->Category_Id)), $locs);
        foreach (['front', 'all.product', 'contact.us', 'services', 'faq'] as $name) {
            $this->assertArrayHasKey(route($name), $locs);
        }
        $this->assertNotContains('', $locs, 'Chaque URL doit avoir une date lastmod.');
    }

    public function test_le_sitemap_exclut_les_pages_privees()
    {
        $body = $this->get('/sitemap.xml')->getContent();

        foreach (['/admin', '/compte', '/panier', '/commande', '/recherche'] as $path) {
            $this->assertStringNotContainsString(url($path), $body);
        }
    }
}
