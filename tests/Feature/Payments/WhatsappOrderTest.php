<?php

namespace Tests\Feature\Payments;

use App\Http\Services\WhatsappOrderService;
use App\Models\Admin\Order;
use App\Models\Setting;
use Gloudemans\Shoppingcart\Facades\Cart;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;

class WhatsappOrderTest extends PaymentsTestCase
{
    private function service(): WhatsappOrderService
    {
        return app(WhatsappOrderService::class);
    }

    public function test_le_numero_vient_du_reglage_whatsapp_au_format_international()
    {
        $this->assertSame('22963778779', $this->service()->number());
    }

    public function test_le_numero_se_replie_sur_call_us_si_whatsapp_est_vide()
    {
        Setting::where('slug', 'whatsapp')->update(['value' => '']);
        Setting::updateOrCreate(['slug' => 'call_us'], ['value' => '+229 01 63 77 87 79']);

        $this->assertSame('2290163778779', $this->service()->number());
    }

    public function test_le_message_de_commande_contient_les_informations_attendues()
    {
        $order = $this->makeOrder($this->makeUser(), WHATSAPP, 25000, ['Order_Number' => 'AB12CD', 'Delivery_Charge' => 2000, 'Grand_Total' => 27000]);
        $this->addLine($order, 'Mug personnalisé', 2, 10000, ['Size' => 'M']);
        $this->addLine($order, 'Carnet A5', 1, 5000);

        $message = $this->service()->orderMessage($order);

        $this->assertStringContainsString('Commande n° AB12CD', $message);
        $this->assertStringContainsString('- 2 x Mug personnalisé (M) : 20 000 FCFA', $message);
        $this->assertStringContainsString('- 1 x Carnet A5 : 5 000 FCFA', $message);
        $this->assertStringContainsString('Livraison : 2 000 FCFA', $message);
        $this->assertStringContainsString('Total à payer : 27 000 FCFA', $message);
        $this->assertStringContainsString('Nom : Awa Dossou', $message);
        $this->assertStringContainsString('Téléphone : +229 97 11 22 33', $message);
        $this->assertStringContainsString('Adresse de livraison : Rue 12, Littoral, 01, Bénin', $message);
    }

    public function test_le_lien_est_encode_pour_une_url_wa_me()
    {
        $order = $this->makeOrder($this->makeUser(), WHATSAPP, 5000, ['Order_Number' => 'ZZ99YY']);
        $this->addLine($order, 'Café & thé « bio »', 1, 5000);

        $url = $this->service()->initiate($order);

        $this->assertStringStartsWith('https://wa.me/22963778779?text=', $url);
        $query = substr($url, strlen('https://wa.me/22963778779?text='));
        $this->assertDoesNotMatchRegularExpression('/[\s&«»é°]/u', $query, 'Aucun caractère spécial ne doit rester non encodé.');
        $this->assertStringContainsString('%0A', $query);
        $this->assertSame($this->service()->orderMessage($order), rawurldecode($query));
    }

    public function test_le_lien_du_panier_liste_les_articles_et_le_sous_total()
    {
        Cart::add(['id' => 1, 'name' => 'Mug', 'qty' => 3, 'price' => 2500, 'weight' => 0, 'options' => ['size' => 'L']]);

        $url = $this->service()->cartLink(Cart::content());

        $this->assertStringStartsWith('https://wa.me/22963778779?text=', $url);
        $message = rawurldecode(substr($url, strlen('https://wa.me/22963778779?text=')));
        $this->assertStringContainsString('- 3 x Mug (L) : 7 500 FCFA', $message);
        $this->assertStringContainsString('Sous-total : 7 500 FCFA', $message);
    }

    public function test_le_checkout_whatsapp_cree_la_commande_en_attente_avec_le_montant_du_panier()
    {
        Queue::fake();
        $user = $this->makeUser();
        $productId = DB::table('products')->insertGetId([
            'en_Product_Name' => 'Mug', 'fr_Product_Name' => 'Mug', 'en_Product_Slug' => 'mug-test', 'fr_Product_Slug' => 'mug-test',
            'en_About' => '', 'fr_About' => '', 'en_Description' => '', 'fr_Description' => '',
            'en_AdditionalInformation' => '', 'fr_AdditionalInformation' => '', 'en_ShippingReturn' => '', 'fr_ShippingReturn' => '',
            'Price' => 5000, 'Primary_Image' => 'x.jpg', 'Voucher' => '', 'Quantity' => 10,
        ]);
        Cart::add(['id' => $productId, 'name' => 'Mug', 'qty' => 2, 'price' => 5000, 'weight' => 0, 'options' => ['size' => '', 'color' => '', 'image' => 'x.jpg']]);
        $address = ['billing_name' => 'Awa Dossou', 'billing_email' => 'awa@example.test', 'billing_phone' => '+229 97 11 22 33',
            'billing_street_address' => 'Rue 12', 'billing_zipcode' => '01', 'billing_country' => 'Bénin',
            'shipping_name' => 'Awa Dossou', 'shipping_email' => 'awa@example.test', 'shipping_street_address' => 'Rue 12',
            'shipping_state' => 'Littoral', 'shipping_zipcode' => '01', 'shipping_country' => 'Bénin'];

        // Les montants envoyés par le client doivent être ignorés.
        $response = $this->actingAs($user)->post('/commande/valider', $address + ['payment' => 'whatsapp', 'grand_total' => 1, 'amount' => 1, 'subtotal' => 1]);

        $order = Order::where('User_Id', $user->id)->firstOrFail();
        $this->assertSame(WHATSAPP, $order->Payment_Method);
        $this->assertEquals(10000, $order->Grand_Total);
        $this->assertSame(PAYMENT_PENDING, (int) $order->Payment_Status);
        $response->assertRedirect();
        $this->assertStringStartsWith('https://wa.me/22963778779?text=', $response->headers->get('Location'));
        $this->assertStringContainsString(rawurlencode('Commande n° ' . $order->Order_Number), $response->headers->get('Location'));
        $this->assertSame(0, Cart::count());
    }

    public function test_un_mode_non_configure_ne_cree_aucune_commande()
    {
        $user = $this->makeUser();
        Cart::add(['id' => 1, 'name' => 'Mug', 'qty' => 1, 'price' => 5000, 'weight' => 0, 'options' => []]);
        config(['services.fedapay.secret_key' => '']);
        $address = ['billing_name' => 'A', 'billing_email' => 'a@example.test', 'billing_phone' => '1', 'billing_street_address' => 'r', 'billing_zipcode' => '1', 'billing_country' => 'Bénin',
            'shipping_name' => 'A', 'shipping_email' => 'a@example.test', 'shipping_street_address' => 'r', 'shipping_state' => 's', 'shipping_zipcode' => '1', 'shipping_country' => 'Bénin'];

        $this->actingAs($user)->post('/commande/valider', $address + ['payment' => 'fedapay'])->assertSessionHas('error');

        $this->assertSame(0, Order::where('User_Id', $user->id)->count());
    }
}
