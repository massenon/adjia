<?php

namespace Tests\Feature\Seo;

class RobotsTest extends SeoTestCase
{
    public function test_robots_txt_bloque_les_zones_privees_et_declare_le_sitemap()
    {
        $response = $this->get('/robots.txt')->assertOk();
        $this->assertStringStartsWith('text/plain', $response->headers->get('Content-Type'));

        $body = $response->getContent();
        foreach (['/admin', '/compte', '/panier', '/commande'] as $path) {
            $this->assertStringContainsString('Disallow: ' . $path, $body);
        }
        $this->assertStringContainsString('Sitemap: ' . route('sitemap'), $body);
    }

    public function test_robots_txt_ne_bloque_pas_les_ressources_du_site()
    {
        $body = $this->get('/robots.txt')->getContent();

        foreach (['/frontend', '/uploaded_files', '/media', '/css', '/js'] as $path) {
            $this->assertStringNotContainsString('Disallow: ' . $path, $body);
        }
        $this->assertStringNotContainsString("Disallow: /\n", $body);
    }
}
