<?php

namespace Tests\Feature\Seo;

class JsonLdTest extends SeoTestCase
{
    /** Aplatit les blocs (y compris @graph) en une liste de nœuds portant un @type. */
    private function nodes(string $html): array
    {
        $nodes = [];
        foreach ($this->jsonLd($html) as $block) {
            $this->assertSame('https://schema.org', $block['@context'] ?? null);
            foreach ($block['@graph'] ?? [$block] as $node) {
                $nodes[] = $node;
            }
        }

        return $nodes;
    }

    private function types(array $nodes): array
    {
        return array_merge(...array_map(fn ($n) => (array) ($n['@type'] ?? []), $nodes));
    }

    public function test_accueil_expose_localbusiness_et_website_sans_doublon()
    {
        $types = $this->types($this->nodes($this->get('/')->assertOk()->getContent()));

        $this->assertContains('LocalBusiness', $types);
        $this->assertSame(1, count(array_keys($types, 'Organization')), 'Un seul schéma Organization par page.');
        $this->assertSame(1, count(array_keys($types, 'WebSite')));
    }

    public function test_localbusiness_lit_les_reglages_du_site()
    {
        $org = collect($this->nodes($this->get('/')->getContent()))->firstWhere('@id', url('/') . '#organization');

        $this->assertSame('Abomey-Calavi', $org['address']['addressLocality']);
        $this->assertSame('BJ', $org['address']['addressCountry']);
        $this->assertSame('+229 01 63 77 87 79', $org['telephone']);
        $this->assertSame('contact@example.test', $org['email']);
    }

    public function test_fiche_produit_expose_product_offer_xof_et_fil_d_ariane()
    {
        \App\Models\DeliveryCharge::updateOrCreate(['country' => 'Benin'], ['charge' => 2000, 'status' => ACTIVE]);
        $produit = $this->makeProduct(['Price' => 25000, 'Quantity' => 3]);
        $nodes = $this->nodes($this->get(route('single.product', $produit->en_Product_Slug))->assertOk()->getContent());
        $types = $this->types($nodes);

        $this->assertContains('BreadcrumbList', $types);
        $this->assertSame(1, count(array_keys($types, 'Product')));
        $product = collect($nodes)->firstWhere('@type', 'Product');
        $this->assertSame('XOF', $product['offers']['priceCurrency']);
        $this->assertSame('25000', $product['offers']['price']);
        $this->assertSame('https://schema.org/InStock', $product['offers']['availability']);
        $this->assertNotEmpty($product['offers']['validFrom']);
        $this->assertSame(7, $product['offers']['hasMerchantReturnPolicy']['merchantReturnDays']);
        $this->assertSame('BJ', $product['offers']['hasMerchantReturnPolicy']['applicableCountry']);
        $this->assertSame('XOF', $product['offers']['shippingDetails']['shippingRate']['currency']);
        $this->assertSame('2000', $product['offers']['shippingDetails']['shippingRate']['value']);
    }

    public function test_catalogue_expose_itemlist_et_fil_d_ariane()
    {
        $produit = $this->makeProduct();
        $nodes = $this->nodes($this->get('/boutique')->assertOk()->getContent());

        $this->assertContains('BreadcrumbList', $this->types($nodes));
        $page = collect($nodes)->firstWhere('@type', 'CollectionPage');
        $this->assertSame('ItemList', $page['mainEntity']['@type']);
        $this->assertSame(route('single.product', $produit->en_Product_Slug), $page['mainEntity']['itemListElement'][0]['url']);
    }
}
