<?php

namespace Tests\Feature\Seo;

class MetaTagsTest extends SeoTestCase
{
    public function test_accueil_et_fiche_produit_ont_un_canonical_vers_leur_propre_url()
    {
        $produit = $this->makeProduct();
        $url = route('single.product', $produit->en_Product_Slug);

        $this->get('/')->assertOk()->assertSee('<link rel="canonical" href="' . url('/') . '">', false);
        $this->get($url)->assertOk()->assertSee('<link rel="canonical" href="' . $url . '">', false);
    }

    public function test_les_parametres_de_tri_ne_changent_pas_le_canonical_et_sont_noindex()
    {
        $this->makeProduct();

        $this->get('/boutique')->assertOk()
            ->assertSee('content="index,follow"', false)
            ->assertSee('<link rel="canonical" href="' . route('all.product') . '">', false);

        $this->get('/boutique?sort=a-z')->assertOk()
            ->assertSee('content="noindex,follow"', false)
            ->assertSee('<link rel="canonical" href="' . route('all.product') . '">', false);
    }

    public function test_la_pagination_declare_prev_et_next()
    {
        for ($i = 0; $i < 13; $i++) {
            $this->makeProduct();
        }

        $this->get('/boutique')->assertOk()->assertSee('<link rel="next" href="' . route('all.product') . '?page=2">', false);
        $this->get('/boutique?page=2')->assertOk()
            ->assertSee('<link rel="prev"', false)
            ->assertSee('<link rel="canonical" href="' . route('all.product') . '?page=2">', false);
    }

    public function test_les_pages_privees_sont_en_noindex()
    {
        // Les balises SEO des pages sont des données (seeders) : on ne dépend pas de l'état de la base de test.
        foreach (['cart', 'sign-in'] as $slug) {
            \App\Models\SeoSetting::unguarded(fn () => \App\Models\SeoSetting::updateOrCreate(['slug' => $slug], ['title' => 'Page ' . $slug, 'description' => 'Description', 'keywords' => 'adjia']));
        }
        foreach ([route('cart.content'), route('login'), route('category.search', ['search' => 'enseigne'])] as $url) {
            $this->get($url)->assertSee('name="robots" content="noindex', false);
        }
    }

    public function test_image_open_graph_par_defaut_1200x630()
    {
        $this->get('/')->assertSee('og:image" content="' . asset('frontend/amerce/images/og/adjia-og-1200x630.jpg'), false)
            ->assertSee('og:image:width" content="1200"', false)
            ->assertSee('og:image:height" content="630"', false);

        $this->assertSame([1200, 630], array_slice(getimagesize(public_path('frontend/amerce/images/og/adjia-og-1200x630.jpg')), 0, 2));
    }
}
