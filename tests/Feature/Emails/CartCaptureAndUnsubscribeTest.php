<?php

namespace Tests\Feature\Emails;

use App\Models\AbandonedCart;
use App\Models\EmailOptout;
use App\Services\Emails\AbandonedCartService;
use Gloudemans\Shoppingcart\Facades\Cart;
use Illuminate\Routing\Exceptions\InvalidSignatureException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\URL;
use Tests\Feature\ShopTestCase;

class CartCaptureAndUnsubscribeTest extends ShopTestCase
{
    private function fillCart(): int
    {
        $productId = $this->makeProduct('Plaque gravée', 5000);
        Cart::add(['id' => $productId, 'name' => 'Plaque gravée', 'qty' => 2, 'price' => 5000, 'weight' => 0, 'options' => ['size' => '30 cm', 'color' => '', 'image' => 'x.jpg', 'slug' => 'plaque']]);

        return $productId;
    }

    public function test_sans_consentement_rien_n_est_enregistre()
    {
        $this->fillCart();

        $this->postJson('/commande/rappel-panier', ['billing_email' => 'awa@example.test'])->assertStatus(422)->assertJsonValidationErrors('reminder_consent');

        $this->assertSame(0, AbandonedCart::count());
    }

    public function test_avec_consentement_le_panier_de_la_session_est_enregistre_cote_serveur()
    {
        $this->fillCart();

        $this->postJson('/commande/rappel-panier', [
            'reminder_consent' => 1, 'billing_name' => 'Awa Dossou', 'billing_email' => 'AWA@example.test', 'billing_phone' => '+229 97 00 11 22',
            // Données qu'un client malveillant tenterait d'imposer : ignorées.
            'items' => [['name' => 'Gratuit', 'price' => 1]], 'total' => 1,
        ])->assertOk()->assertJson(['saved' => true]);

        $cart = AbandonedCart::firstOrFail();
        $this->assertSame('awa@example.test', $cart->email);
        $this->assertSame('Plaque gravée', $cart->items[0]['name']);
        $this->assertEquals(10000, $cart->total);
        $this->assertNotNull($cart->consent_at);
        $this->assertSame(0, $cart->emails_sent);

        // Un second enregistrement met à jour le même panier (pas de doublon).
        $this->postJson('/commande/rappel-panier', ['reminder_consent' => 1, 'billing_email' => 'awa@example.test'])->assertOk();
        $this->assertSame(1, AbandonedCart::count());
    }

    public function test_une_adresse_desinscrite_n_est_pas_enregistree()
    {
        EmailOptout::create(['email' => 'awa@example.test']);
        $this->fillCart();

        $this->postJson('/commande/rappel-panier', ['reminder_consent' => 1, 'billing_email' => 'awa@example.test'])->assertOk()->assertJson(['saved' => false]);

        $this->assertSame(0, AbandonedCart::count());
    }

    public function test_le_lien_de_relance_remet_les_articles_au_prix_du_catalogue_et_ouvre_la_commande()
    {
        $productId = $this->makeProduct('Plaque gravée', 5000);
        $cart = AbandonedCart::create([
            'token' => str_repeat('b', 40), 'email' => 'awa@example.test', 'consent_at' => now(), 'last_activity_at' => now(), 'total' => 1,
            'items' => [['product_id' => $productId, 'name' => 'Plaque gravée', 'qty' => 3, 'price' => 1, 'size' => '30 cm', 'color' => null, 'image' => null, 'slug' => 'x']],
        ]);

        $this->get('/panier/reprendre/' . $cart->token)->assertRedirect(route('checkout'));

        $this->assertSame(3, (int) Cart::count());
        $this->assertEquals(15000, (float) Cart::subtotal());
    }

    public function test_un_lien_inconnu_ou_un_panier_deja_paye_ne_remet_rien()
    {
        AbandonedCart::create([
            'token' => str_repeat('c', 40), 'status' => AbandonedCart::STATUS_RECOVERED, 'items' => [['product_id' => 1, 'name' => 'x', 'qty' => 1, 'price' => 1]], 'total' => 1,
        ]);

        $this->get('/panier/reprendre/' . str_repeat('c', 40))->assertRedirect(route('front'));
        $this->get('/panier/reprendre/' . str_repeat('z', 40))->assertRedirect(route('front'));
        $this->get('/panier/reprendre/trop-court')->assertNotFound();

        $this->assertSame(0, Cart::count());
    }

    public function test_la_desinscription_exige_un_lien_signe_et_une_confirmation()
    {
        $this->seedFrontLayout();
        $cart = AbandonedCart::create([
            'token' => str_repeat('d', 40), 'email' => 'awa@example.test', 'items' => [['product_id' => 1, 'name' => 'x', 'qty' => 1, 'price' => 1]], 'total' => 1, 'last_activity_at' => now(),
        ]);
        $url = URL::signedRoute('emails.unsubscribe', ['e' => Crypt::encryptString('awa@example.test')]);

        // Sans signature valide : refus (la page d'erreur du site dépend de réglages absents de la base de test).
        $this->withoutExceptionHandling();
        foreach ([
            fn () => $this->get(route('emails.unsubscribe', ['e' => Crypt::encryptString('awa@example.test')])),
            fn () => $this->post('/emails/desinscription?e=' . urlencode(Crypt::encryptString('awa@example.test'))),
        ] as $request) {
            try {
                $request();
                $this->fail('Un lien non signé doit être refusé.');
            } catch (InvalidSignatureException $e) {
                $this->assertNotNull($e);
            }
        }
        $this->withExceptionHandling();

        // Un simple GET (antivirus, prévisualisation) n'a aucun effet.
        $this->get($url)->assertOk()->assertSee('Confirmer la désinscription');
        $this->assertFalse(EmailOptout::where('email', 'awa@example.test')->exists());

        $post = parse_url($url);
        $this->post($post['path'] . '?' . $post['query'])->assertOk()->assertSee('Vous êtes désinscrit');

        $this->assertTrue(EmailOptout::where('email', 'awa@example.test')->exists());
        $this->assertSame(AbandonedCart::STATUS_UNSUBSCRIBED, $cart->fresh()->status);
    }

    public function test_le_service_ne_garde_pas_un_panier_vide()
    {
        $this->assertNull(app(AbandonedCartService::class)->capture(Cart::content(), ['email' => 'awa@example.test'], null));
    }
}
