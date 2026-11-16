<?php

namespace Tests\Feature\Blog;

use App\Models\Admin\Blog;
use App\Models\Admin\Tag;
use Illuminate\Support\Facades\Cache;
use Tests\Feature\Seo\SeoTestCase;

class BlogTest extends SeoTestCase
{
    private function article(array $attrs = []): Blog
    {
        return Blog::create($attrs + [
            'en_Title' => 'Titre', 'fr_Title' => 'Choisir une enseigne lumineuse', 'Small_Image' => 'absent.jpg', 'Big_Image' => 'absent.jpg',
            'en_Description_One' => 'Intro de test.', 'fr_Description_One' => 'Intro de test.',
            'en_Description_Two' => '<p>Corps de test.</p><script>alert(1)</script>', 'fr_Description_Two' => '<p>Corps de test.</p><script>alert(1)</script>',
        ]);
    }

    /** Titres des cartes de la liste principale (la barre latérale « récents » est exclue). */
    private function titresListes(string $url): array
    {
        $html = $this->get($url)->assertOk()->getContent();
        preg_match_all('#<h3 class="entry-title h5">\s*<a[^>]*>(.*?)</a>#s', $html, $m);

        return array_map('trim', $m[1]);
    }

    public function test_le_slug_est_genere_et_unique()
    {
        $a = $this->article();
        $b = $this->article();

        $this->assertSame('choisir-une-enseigne-lumineuse', $a->slug);
        $this->assertSame('choisir-une-enseigne-lumineuse-2', $b->slug);
    }

    public function test_la_fiche_est_servie_par_slug_avec_json_ld_og_image_temps_de_lecture_et_html_assaini()
    {
        $a = $this->article();

        $html = $this->get(route('blog.details', $a->slug))->assertOk()->getContent();

        $this->assertStringContainsString('min de lecture', $html);
        $this->assertStringContainsString('property="og:image"', $html);
        $this->assertStringNotContainsString('alert(1)', $html);
        $this->assertStringContainsString(route('blog.details', $a->slug), $html);
        $types = array_column($this->jsonLd($html), '@type');
        $this->assertContains('Article', $types);
        $this->assertContains('BreadcrumbList', $types);
        $this->assertSame(1, substr_count($html, '<h1'));
    }

    public function test_lancienne_url_par_identifiant_redirige_en_301_vers_le_slug()
    {
        $a = $this->article();

        $this->get('/blog/article/' . $a->id)->assertStatus(301)->assertRedirect(route('blog.details', $a->slug));
        $this->get('/blog/blog-details/' . $a->id)->assertStatus(301)->assertRedirect(route('blog.details', $a->slug));
        $this->get('/blog/article/999999')->assertNotFound();
        $this->get('/blog/inexistant')->assertNotFound();
    }

    public function test_la_liste_filtre_par_recherche_et_par_mot_cle_et_pagine()
    {
        $laser = $this->article(['fr_Title' => 'Guide laser', 'en_Title' => 'Guide laser']);
        $enseigne = $this->article(['fr_Title' => 'Enseigne en relief', 'en_Title' => 'Enseigne en relief', 'fr_Description_Two' => '<p>Texte</p>', 'en_Description_Two' => '<p>Texte</p>']);
        Tag::create(['blog_id' => $laser->id, 'Tag' => ['Laser', 'Gravure']]);
        Tag::create(['blog_id' => $enseigne->id, 'Tag' => ['Enseignes']]);

        $this->assertSame(['Enseigne en relief'], $this->titresListes(route('blog', ['q' => 'relief'])));
        $this->assertSame(['Guide laser'], $this->titresListes(route('blog', ['tag' => 'Laser'])));
        $this->get(route('blog', ['q' => 'zzz']))->assertOk()->assertSee('Aucun article ne correspond');

        foreach (range(1, 7) as $i) {
            $this->article(['fr_Title' => "Article numéro $i"]);
        }
        $this->get(route('blog'))->assertOk()->assertSee('rel="next"', false);
    }

    public function test_le_sitemap_utilise_les_slugs()
    {
        $a = $this->article();
        Cache::forget('seo.sitemap');

        $xml = $this->get('/sitemap.xml')->getContent();

        $this->assertStringContainsString(route('blog.details', $a->slug), $xml);
        $this->assertStringNotContainsString('/blog/article/', $xml);
    }
}
