<?php

namespace Tests\Feature\Payments;

use App\Http\Controllers\Frontend\OrderPaymentController;
use App\Http\Services\KkiapayService;
use Illuminate\Support\Facades\Auth;

class KkiapayPageTest extends PaymentsTestCase
{
    public function test_la_page_kkiapay_utilise_le_montant_de_la_commande_enregistree_sans_exposer_les_cles_privees()
    {
        config([
            'services.kkiapay.public_key' => 'pk_fixture',
            'services.kkiapay.private_key' => 'sk_fixture',
            'services.kkiapay.secret' => 'secret_fixture',
        ]);
        $user = $this->makeUser();
        $order = $this->makeOrder($user, KKIAPAY, 10000);
        Auth::login($user);

        // Le contrôleur ne lit aucune donnée de la requête : le montant vient de la commande.
        $view = app(OrderPaymentController::class)->kkiapayPage($order, app(KkiapayService::class));

        $this->assertSame(10000, $view->getData()['amount']);
        $this->assertSame('pk_fixture', $view->getData()['publicKey']);
        $this->assertArrayNotHasKey('privateKey', $view->getData());
    }
}
