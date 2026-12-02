<?php

namespace Tests\Feature\Payments;

use PHPUnit\Framework\Attributes\DataProvider;

use App\Http\Services\Payments\PaymentConfirmation;
use App\Http\Services\Payments\VerifiedTransaction;

class PaymentConfirmationTest extends PaymentsTestCase
{
    private function confirmation(): PaymentConfirmation
    {
        return app(PaymentConfirmation::class);
    }

    public function test_une_transaction_conforme_valide_la_commande_une_seule_fois()
    {
        $order = $this->makeOrder($this->makeUser(), FEDAPAY, 10000);
        $tx = new VerifiedTransaction('555', true, 10000, 'XOF', $order->Order_Number);

        $this->assertSame(PaymentConfirmation::CONFIRMED, $this->confirmation()->confirm($order, FEDAPAY, $tx));
        $this->assertTrue($order->fresh()->isPaid());
        $this->assertSame('555', $order->fresh()->txn);

        // Idempotence : un second appel (webhook rejoué) ne revalide pas.
        $this->assertSame(PaymentConfirmation::ALREADY_PAID, $this->confirmation()->confirm($order->fresh(), FEDAPAY, $tx));
    }

    #[DataProvider('transactionsIncorrectes')]
    public function test_une_transaction_incorrecte_est_rejetee(array $override)
    {
        $order = $this->makeOrder($this->makeUser(), KKIAPAY, 10000);
        $values = array_merge(['paid' => true, 'amount' => 10000, 'currency' => 'XOF', 'reference' => $order->Order_Number], $override);
        $tx = new VerifiedTransaction('tx1', $values['paid'], $values['amount'], $values['currency'], $values['reference']);

        $this->assertSame(PaymentConfirmation::REJECTED, $this->confirmation()->confirm($order, KKIAPAY, $tx));
        $this->assertFalse($order->fresh()->isPaid());
    }

    public static function transactionsIncorrectes(): array
    {
        return [
            'montant inférieur' => [['amount' => 100]],
            'montant supérieur' => [['amount' => 10001]],
            'devise différente' => [['currency' => 'EUR']],
            'non payée' => [['paid' => false]],
            'autre référence' => [['reference' => 'AUTRE1']],
        ];
    }

    public function test_un_mode_de_paiement_different_est_rejete()
    {
        $order = $this->makeOrder($this->makeUser(), BANK_TRANSFER, 10000);
        $tx = new VerifiedTransaction('tx2', true, 10000, 'XOF', $order->Order_Number);

        $this->assertSame(PaymentConfirmation::REJECTED, $this->confirmation()->confirm($order, FEDAPAY, $tx));
    }

    public function test_une_transaction_deja_utilisee_ne_valide_pas_une_autre_commande()
    {
        $user = $this->makeUser();
        $first = $this->makeOrder($user, KKIAPAY, 10000);
        $second = $this->makeOrder($user, KKIAPAY, 10000);
        $this->confirmation()->confirm($first, KKIAPAY, new VerifiedTransaction('same', true, 10000, 'XOF', $first->Order_Number));

        $reused = new VerifiedTransaction('same', true, 10000, 'XOF', $second->Order_Number);

        $this->assertSame(PaymentConfirmation::REJECTED, $this->confirmation()->confirm($second, KKIAPAY, $reused));
        $this->assertFalse($second->fresh()->isPaid());
    }
}
