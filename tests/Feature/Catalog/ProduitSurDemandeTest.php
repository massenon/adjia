<?php

namespace Tests\Feature\Catalog;

use Tests\Feature\Seo\SeoTestCase;

/** Produit « sur demande » (prix 0) : jamais gratuit, jamais achetable en ligne, devis et WhatsApp à la place. */
class ProduitSurDemandeTest extends SeoTestCase
{
    private function surDemande()
    {
        return $this->makeProduct(['Price' => 0, 'Discount_Price' => 0, 'price_from' => 0]);
    }

    public function test_la_fiche_affiche_sur_demande_sans_bouton_d_achat_ni_offre_structuree()
    {
        $produit = $this->surDemande();
        $html = $this->get(route('single.product', $produit->en_Product_Slug))->assertOk()->getContent();

        $this->assertStringContainsString('Sur demande', $html);
        $this->assertStringContainsString('Demander un devis', $html);
        $this->assertStringNotContainsString('Ajouter au panier', $html);
        $this->assertStringNotContainsString('data-redirect="' . route('checkout') . '"', $html);
        $product = collect($this->jsonLd($html))->flatMap(fn ($b) => $b['@graph'] ?? [$b])->firstWhere('@type', 'Product');
        $this->assertArrayNotHasKey('offers', $product);
    }

    public function test_un_produit_au_prix_connu_reste_achetable()
    {
        $produit = $this->makeProduct(['Price' => 25000, 'Discount_Price' => 25000]);
        $html = $this->get(route('single.product', $produit->en_Product_Slug))->assertOk()->getContent();

        $this->assertStringContainsString('Ajouter au panier', $html);
        $this->assertStringNotContainsString('Sur demande', $html);
    }

    public function test_la_carte_du_catalogue_affiche_sur_demande()
    {
        $this->surDemande();

        $this->get(route('all.product'))->assertOk()->assertSee('Sur demande');
    }

    public function test_le_panier_refuse_un_produit_sur_demande()
    {
        $produit = $this->surDemande();

        $this->postJson(route('add.to.cart'), ['product_id' => $produit->id, 'quantity' => 1], ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertStatus(422);
        $this->assertSame(0, \Gloudemans\Shoppingcart\Facades\Cart::count());
    }
}
