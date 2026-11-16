<?php

namespace Tests\Feature\Checkout;

use App\Mail\OrderConfirmationMail;
use App\Models\AbandonedCart;
use App\Models\Admin\Billing;
use App\Models\Admin\Order;
use Gloudemans\Shoppingcart\Facades\Cart;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\Feature\ShopTestCase;

class GuestCheckoutTest extends ShopTestCase
{
    private int $productId;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->seedFrontLayout();
        config([
            'services.kkiapay.public_key' => 'pk_fixture', 'services.kkiapay.private_key' => 'sk_fixture', 'services.kkiapay.secret' => 'secret_fixture',
        ]);
        DB::table('delivery_charges')->updateOrInsert(['country' => 'Benin'], ['charge' => 2000, 'status' => ACTIVE]);
        $this->productId = $this->makeProduct('Mug', 5000);
        Cart::add(['id' => $this->productId, 'name' => 'Mug', 'qty' => 2, 'price' => 5000, 'weight' => 0, 'options' => ['size' => '', 'color' => '', 'image' => 'x.jpg', 'slug' => 'mug']]);
    }

    private function form(array $override = []): array
    {
        return $override + [
            'billing_name' => 'Awa Dossou', 'billing_phone' => '+229 97 11 22 33', 'billing_street_address' => 'Rue 12, Cotonou',
            'billing_country' => 'Benin', 'payment' => 'whatsapp', 'agree' => '1',
        ];
    }

    public function test_un_invite_commande_avec_nom_telephone_adresse_sans_email()
    {
        // Les montants envoyés par le navigateur sont ignorés.
        $response = $this->post('/commande/valider-invite', $this->form(['grand_total' => 1, 'amount' => 1, 'subtotal' => 1]));

        $order = Order::firstOrFail();
        $this->assertNull($order->User_Id);
        $this->assertEquals(10000, $order->Sub_Total);
        $this->assertEquals(12000, $order->Grand_Total, 'sous-total + frais de livraison du Bénin, recalculés côté serveur');
        $this->assertSame(WHATSAPP, $order->Payment_Method);
        $this->assertSame(PAYMENT_PENDING, (int) $order->Payment_Status);
        $this->assertSame('Awa Dossou', json_decode($order->billing_address, true)['name']);
        $this->assertSame('Rue 12, Cotonou', json_decode($order->shipping_address, true)['street']);
        $this->assertCount(1, $order->order_details);
        $this->assertSame(0, Cart::count());
        $this->assertStringStartsWith('https://wa.me/22963778779?text=', $response->headers->get('Location'));
        $this->assertContains($order->Order_Number, session('guest_orders'));
        Mail::assertNothingQueued();
    }

    public function test_avec_un_email_la_confirmation_est_envoyee()
    {
        $this->post('/commande/valider-invite', $this->form(['billing_email' => 'awa@example.test']));

        Mail::assertQueued(OrderConfirmationMail::class, fn ($m) => $m->hasTo('awa@example.test'));
    }

    public function test_un_client_connecte_utilise_le_meme_formulaire_et_son_adresse_est_conservee()
    {
        $user = $this->makeUser();

        $this->actingAs($user)->post('/commande/valider', $this->form(['billing_email' => 'awa@example.test']))->assertRedirect();

        $order = Order::firstOrFail();
        $this->assertSame($user->id, (int) $order->User_Id);
        $this->assertSame('Rue 12, Cotonou', Billing::where('User_Id', $user->id)->firstOrFail()->Street);
        $this->assertNotNull($order->Billing_Id);
    }

    public function test_erreurs_en_francais_et_panier_conserve()
    {
        $response = $this->from('/commande')->post('/commande/valider-invite', ['billing_name' => '', 'billing_phone' => 'abc', 'billing_email' => 'pas-un-email', 'payment' => 'paypal']);

        $response->assertRedirect('/commande')->assertSessionHasErrors(['billing_name', 'billing_phone', 'billing_email', 'billing_street_address', 'billing_country', 'payment', 'agree']);
        $errors = session('errors')->getBag('default');
        $this->assertSame('Indiquez votre nom complet.', $errors->first('billing_name'));
        $this->assertSame('Saisissez un numéro de téléphone valide (ex. +229 01 63 77 87 79).', $errors->first('billing_phone'));
        $this->assertSame('Acceptez les conditions générales pour valider votre commande.', $errors->first('agree'));
        $this->assertSame(0, Order::count());
        $this->assertSame(2, Cart::count());
    }

    public function test_un_mode_non_configure_ne_cree_aucune_commande_et_garde_le_panier()
    {
        config(['services.kkiapay.secret' => '']);

        $this->from('/commande')->post('/commande/valider-invite', $this->form(['payment' => 'kkiapay']))->assertRedirect('/commande');

        $this->assertSame(0, Order::count());
        $this->assertSame(2, Cart::count());
    }

    public function test_une_erreur_d_enregistrement_annule_tout_et_garde_le_panier()
    {
        Cart::destroy();
        // Quantité hors limites de la colonne décimale : l'insertion d'une ligne échoue après la création de la commande.
        Cart::add(['id' => $this->productId, 'name' => 'Mug', 'qty' => 99999999, 'price' => 1, 'weight' => 0, 'options' => ['size' => '', 'color' => '', 'image' => 'x.jpg']]);

        $this->from('/commande')->post('/commande/valider-invite', $this->form())->assertRedirect('/commande')->assertSessionHas('error');

        $this->assertSame(0, Order::count(), 'la commande est annulée avec ses lignes');
        $this->assertSame(1, Cart::content()->count(), 'le panier est conservé');
    }

    public function test_la_commande_est_toujours_recalculee_depuis_le_panier_de_la_session()
    {
        // Un prix injecté dans la requête ne change rien : le panier fait foi.
        $this->post('/commande/valider-invite', $this->form(['payment' => 'whatsapp', 'price' => 1, 'Grand_Total' => 1, 'items' => [['price' => 1]]]));

        $this->assertEquals(10000, Order::firstOrFail()->Sub_Total);
    }

    public function test_un_invite_accede_a_la_page_kkiapay_de_sa_commande_et_pas_a_celle_d_un_autre()
    {
        $response = $this->post('/commande/valider-invite', $this->form(['payment' => 'kkiapay']));
        $order = Order::firstOrFail();
        $response->assertRedirect(route('payments.kkiapay.pay', $order->Order_Number));

        $page = $this->get(route('payments.kkiapay.pay', $order->Order_Number));
        $page->assertOk();
        $page->assertSee('12000', false);

        // Autre navigateur (autre session) : introuvable.
        $this->flushSession();
        $this->get(route('payments.kkiapay.pay', $order->Order_Number))->assertNotFound();
    }

    public function test_la_commande_d_un_client_connecte_reste_inaccessible_a_un_invite()
    {
        $user = $this->makeUser();
        $order = $this->makeOrder($user, ['Payment_Method' => KKIAPAY]);

        $this->get(route('payments.kkiapay.pay', $order->Order_Number))->assertNotFound();
        $this->actingAs($this->makeUser())->get(route('payments.kkiapay.pay', $order->Order_Number))->assertNotFound();
    }

    public function test_le_consentement_enregistre_le_panier_pour_un_paiement_en_ligne_seulement()
    {
        $this->post('/commande/valider-invite', $this->form(['payment' => 'kkiapay', 'billing_email' => 'awa@example.test', 'reminder_consent' => '1']));

        $cart = AbandonedCart::firstOrFail();
        $this->assertSame(Order::firstOrFail()->id, (int) $cart->order_id);
        $this->assertSame('awa@example.test', $cart->email);
        $this->assertSame('Mug', $cart->items[0]['name']);
    }

    public function test_sans_consentement_ou_par_whatsapp_aucun_panier_n_est_enregistre()
    {
        $this->post('/commande/valider-invite', $this->form(['payment' => 'kkiapay', 'billing_email' => 'awa@example.test']));
        $this->assertSame(0, AbandonedCart::count());

        Cart::add(['id' => $this->productId, 'name' => 'Mug', 'qty' => 1, 'price' => 5000, 'weight' => 0, 'options' => ['size' => '', 'color' => '', 'image' => 'x.jpg']]);
        $this->post('/commande/valider-invite', $this->form(['payment' => 'whatsapp', 'billing_email' => 'awa@example.test', 'reminder_consent' => '1']));
        $this->assertSame(0, AbandonedCart::count());
    }

    public function test_la_page_de_commande_n_a_que_les_champs_utiles_et_propose_les_trois_moyens()
    {
        $this->seedFrontLayout();

        $html = $this->get('/commande')->assertOk()->getContent();

        $this->assertStringContainsString('action="' . route('guest.checkout.order') . '"', $html);
        foreach (['billing_name', 'billing_phone', 'billing_email', 'billing_street_address', 'billing_state', 'billing_country'] as $name) {
            $this->assertStringContainsString('name="' . $name . '"', $html);
        }
        foreach (['shipping_name', 'billing_zipcode', 'shipping_zipcode'] as $removed) {
            $this->assertStringNotContainsString('name="' . $removed . '"', $html);
        }
        $this->assertDoesNotMatchRegularExpression('/name="billing_email"[^>]*required/', $html);
        $this->assertMatchesRegularExpression('/id="reminder_consent"(?![^>]*checked)/', $html);
        foreach (['fedapay', 'kkiapay', 'whatsapp'] as $slug) {
            $this->assertStringContainsString('value="' . $slug . '"', $html);
        }
        $this->assertStringNotContainsString('value="paypal"', $html);
        $this->assertStringContainsString('id="total-cost-curr"', $html);
        $this->assertStringContainsString('checkout-mobile-bar', $html);
    }

    public function test_un_panier_vide_redirige_vers_l_accueil()
    {
        Cart::destroy();

        $this->get('/commande')->assertRedirect(route('front'));
        $this->post('/commande/valider-invite', $this->form())->assertRedirect(route('front'));
        $this->assertSame(0, Order::count());
    }
}
