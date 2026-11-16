<?php

namespace Tests\Feature\Payments;

use App\Http\Services\FedapayService;
use App\Http\Services\Payments\VerifiedTransaction;
use Illuminate\Support\Facades\Http;

class PaymentWebhookTest extends PaymentsTestCase
{
    private const FEDAPAY_SECRET = 'whsec_test_fixture';
    private const KKIAPAY_SECRET = 'kk_secret_fixture';

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'services.fedapay.webhook_secret' => self::FEDAPAY_SECRET,
            'services.kkiapay.public_key' => 'pk_fixture',
            'services.kkiapay.private_key' => 'sk_fixture',
            'services.kkiapay.secret' => self::KKIAPAY_SECRET,
            'services.kkiapay.sandbox' => true,
        ]);
    }

    private function fedapayPayload(string $transactionId = '777'): string
    {
        return json_encode(['name' => 'transaction.approved', 'entity' => ['id' => $transactionId]]);
    }

    /**
     * Requête serveur d'un webhook FedaPay, signée avec $secret (format « t=horodatage,s=hmac »).
     */
    private function fedapayServer(string $payload, string $secret = self::FEDAPAY_SECRET, ?int $time = null): array
    {
        $time = $time ?? time();

        return [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X-FEDAPAY-SIGNATURE' => "t=$time,s=" . hash_hmac('sha256', "$time.$payload", $secret),
        ];
    }

    private function postFedapay(string $payload, array $server)
    {
        return $this->call('POST', '/webhooks/fedapay', [], [], [], $server, $payload);
    }

    public function test_webhook_fedapay_avec_signature_invalide_est_rejete()
    {
        $order = $this->makeOrder($this->makeUser(), FEDAPAY);
        $payload = $this->fedapayPayload();

        $this->postFedapay($payload, $this->fedapayServer($payload, 'mauvais_secret'))->assertStatus(400);

        $this->assertFalse($order->fresh()->isPaid());
    }

    public function test_webhook_fedapay_sans_signature_ou_avec_horodatage_expire_est_rejete()
    {
        $payload = $this->fedapayPayload();

        $this->postFedapay($payload, ['CONTENT_TYPE' => 'application/json'])->assertStatus(400);
        $this->postFedapay($payload, $this->fedapayServer($payload, self::FEDAPAY_SECRET, time() - 3600))->assertStatus(400);
    }

    public function test_webhook_fedapay_valide_confirme_la_commande_et_le_rejeu_est_sans_effet()
    {
        $order = $this->makeOrder($this->makeUser(), FEDAPAY, 10000);
        $this->partialMock(FedapayService::class, function ($mock) use ($order) {
            $mock->shouldReceive('fetch')->with('777')->andReturn(new VerifiedTransaction('777', true, 10000, 'XOF', $order->Order_Number));
        });
        $payload = $this->fedapayPayload('777');

        $this->postFedapay($payload, $this->fedapayServer($payload))->assertOk();
        $this->assertTrue($order->fresh()->isPaid());
        $paidAt = $order->fresh()->updated_at;

        $this->travel(5)->seconds();
        $this->postFedapay($payload, $this->fedapayServer($payload))->assertOk();

        $this->assertEquals($paidAt, $order->fresh()->updated_at, 'Le rejeu du webhook ne doit pas modifier la commande.');
    }

    public function test_webhook_fedapay_ne_valide_pas_si_le_montant_relu_ne_correspond_pas()
    {
        $order = $this->makeOrder($this->makeUser(), FEDAPAY, 10000);
        $this->partialMock(FedapayService::class, function ($mock) use ($order) {
            $mock->shouldReceive('fetch')->andReturn(new VerifiedTransaction('777', true, 500, 'XOF', $order->Order_Number));
        });
        $payload = $this->fedapayPayload();

        $this->postFedapay($payload, $this->fedapayServer($payload))->assertOk();

        $this->assertFalse($order->fresh()->isPaid());
    }

    public function test_webhook_kkiapay_sans_le_bon_secret_est_rejete()
    {
        $order = $this->makeOrder($this->makeUser(), KKIAPAY);
        Http::fake();

        $this->postJson('/webhooks/kkiapay', ['transactionId' => 'abc', 'isPaymentSucces' => true])->assertStatus(401);
        $this->postJson('/webhooks/kkiapay', ['transactionId' => 'abc'], ['x-kkiapay-secret' => 'faux'])->assertStatus(401);

        Http::assertNothingSent();
        $this->assertFalse($order->fresh()->isPaid());
    }

    public function test_webhook_kkiapay_ne_croit_pas_le_contenu_et_relit_la_transaction()
    {
        $order = $this->makeOrder($this->makeUser(), KKIAPAY, 10000);
        Http::fake(['api-sandbox.kkiapay.me/*' => Http::response(['status' => 'FAILED', 'amount' => 10000, 'stateData' => $order->Order_Number])]);

        // Le payload prétend que le paiement a réussi : seule la réponse de l'API compte.
        $this->postJson('/webhooks/kkiapay', ['transactionId' => 'abc123', 'isPaymentSucces' => true, 'amount' => 10000], ['x-kkiapay-secret' => self::KKIAPAY_SECRET])->assertOk();

        $this->assertFalse($order->fresh()->isPaid());
    }

    public function test_webhook_kkiapay_valide_confirme_puis_ignore_le_rejeu()
    {
        $order = $this->makeOrder($this->makeUser(), KKIAPAY, 10000);
        Http::fake(['api-sandbox.kkiapay.me/*' => Http::response(['status' => 'SUCCESS', 'amount' => 10000, 'stateData' => $order->Order_Number])]);
        $headers = ['x-kkiapay-secret' => self::KKIAPAY_SECRET];

        $this->postJson('/webhooks/kkiapay', ['transactionId' => 'abc123'], $headers)->assertOk();
        $this->assertTrue($order->fresh()->isPaid());
        $this->assertSame('abc123', $order->fresh()->txn);

        $this->postJson('/webhooks/kkiapay', ['transactionId' => 'abc123'], $headers)->assertOk();
        $this->assertTrue($order->fresh()->isPaid());

        Http::assertSent(function ($request) {
            return $request->hasHeader('x-private-key', 'sk_fixture') && $request['transactionId'] === 'abc123';
        });
    }

    public function test_verification_kkiapay_navigateur_est_reservee_au_proprietaire_de_la_commande()
    {
        $owner = $this->makeUser();
        $order = $this->makeOrder($owner, KKIAPAY, 10000);
        Http::fake(['api-sandbox.kkiapay.me/*' => Http::response(['status' => 'SUCCESS', 'amount' => 10000, 'stateData' => $order->Order_Number])]);
        $url = route('payments.kkiapay.verify', $order->Order_Number);

        // Ni connecté ni auteur invité de la commande : introuvable.
        $this->postJson($url, ['transactionId' => 'abc123'])->assertNotFound();
        $this->actingAs($this->makeUser())->postJson($url, ['transactionId' => 'abc123'])->assertNotFound();
        $this->assertFalse($order->fresh()->isPaid());

        $this->actingAs($owner)->postJson($url, ['transactionId' => 'abc123'])->assertOk()->assertJson(['success' => true]);
        $this->assertTrue($order->fresh()->isPaid());
    }

    public function test_retour_fedapay_d_un_autre_utilisateur_est_refuse()
    {
        $order = $this->makeOrder($this->makeUser(), FEDAPAY);

        $this->actingAs($this->makeUser())->get(route('payments.fedapay.return', $order->Order_Number))->assertNotFound();
    }
}
