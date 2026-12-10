<?php

namespace Tests\Feature\Cart;

use App\Models\Setting;
use Database\Seeders\CartSettingSeeder;
use Tests\Feature\Seo\SeoTestCase;

/** Le panier se désactive et se réactive depuis l'administration (réglage « cart_enabled »). */
class CartSwitchTest extends SeoTestCase
{
    private function reglage(?string $valeur): void
    {
        if ($valeur === null) {
            Setting::where('slug', 'cart_enabled')->delete();
        } else {
            Setting::updateOrCreate(['slug' => 'cart_enabled'], ['value' => $valeur]);
        }
        view()->share('allsettings', array_merge(view()->shared('allsettings', []), ['cart_enabled' => $valeur]));
    }

    public function test_sans_reglage_ou_a_zero_le_panier_est_desactive()
    {
        $this->reglage(null);
        $this->assertFalse(cartEnabled());
        $this->reglage('0');
        $this->assertFalse(cartEnabled());
        $this->reglage('1');
        $this->assertTrue(cartEnabled());
    }

    public function test_fiche_produit_sans_panier_garde_le_devis_et_masque_ajouter_et_commander()
    {
        $produit = $this->makeProduct(['Price' => 25000, 'Quantity' => 3]);
        $this->reglage('0');

        $html = $this->get(route('single.product', $produit->en_Product_Slug))->assertOk()->getContent();

        $this->assertStringNotContainsString('js-add-to-cart', $html);
        $this->assertStringNotContainsString('Ajouter au panier', $html);
        $this->assertStringNotContainsString('id="shoppingCart"', $html);
        $this->assertStringNotContainsString('js-cart-count', $html);
        $this->assertStringContainsString('Demander un devis', $html);
    }

    public function test_fiche_produit_avec_panier_reactive_garde_le_comportement_habituel()
    {
        $produit = $this->makeProduct(['Price' => 25000, 'Quantity' => 3]);
        $this->reglage('1');

        $html = $this->get(route('single.product', $produit->en_Product_Slug))->assertOk()->getContent();

        $this->assertStringContainsString('js-add-to-cart', $html);
        $this->assertStringContainsString('Ajouter au panier', $html);
        $this->assertStringContainsString('id="shoppingCart"', $html);
    }

    public function test_les_routes_du_panier_et_du_paiement_sont_refusees_quand_il_est_desactive()
    {
        $produit = $this->makeProduct();
        $this->reglage('0');

        $this->postJson(route('add.to.cart'), ['id' => $produit->id])->assertStatus(403);
        $this->get(route('cart.content'))->assertRedirect(route('contact.us'));
        $this->get(route('checkout'))->assertRedirect(route('contact.us'));
        $this->post(route('buy.now'), ['id' => $produit->id])->assertRedirect(route('contact.us'));
    }

    public function test_les_routes_du_panier_repondent_de_nouveau_une_fois_reactive()
    {
        $this->reglage('1');

        $this->get(route('cart.content'))->assertOk();
    }

    public function test_produit_a_partir_de_affiche_le_prix_de_depart_la_livraison_et_reste_sans_achat_en_ligne()
    {
        $this->reglage('1');
        $produit = $this->makeProduct(['Price' => 0, 'Discount_Price' => 0, 'prix_a_partir_de' => 200000]);

        $html = $this->get(route('single.product', $produit->en_Product_Slug))->assertOk()->getContent();

        $this->assertStringContainsString('À partir de', $html);
        $this->assertMatchesRegularExpression('/200[\s\x{00A0}\x{202F}]000/u', $html);
        $this->assertStringContainsString('Demander un devis', $html);
        $this->assertStringNotContainsString('Ajouter au panier', $html);
        $this->assertStringContainsString('7 à 14 jours', $html);
        $noeuds = collect($this->jsonLd($html))->flatMap(fn ($bloc) => $bloc['@graph'] ?? [$bloc]);
        $offre = $noeuds->firstWhere('@type', 'Product')['offers'] ?? null;
        $this->assertSame('AggregateOffer', $offre['@type'] ?? null);
        $this->assertSame('200000', $offre['lowPrice'] ?? null);
    }

    public function test_le_seeder_cree_le_reglage_desactive_et_n_ecrase_jamais_un_choix()
    {
        $this->reglage(null);
        $this->seed(CartSettingSeeder::class);
        $this->assertSame('0', Setting::where('slug', 'cart_enabled')->value('value'));

        Setting::where('slug', 'cart_enabled')->update(['value' => '1']);
        $this->seed(CartSettingSeeder::class);
        $this->assertSame('1', Setting::where('slug', 'cart_enabled')->value('value'));
    }
}
