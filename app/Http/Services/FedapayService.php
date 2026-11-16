<?php

namespace App\Http\Services;

use App\Http\Services\Payments\OrderPaymentGateway;
use App\Http\Services\Payments\VerifiedTransaction;
use App\Models\Admin\Order;
use FedaPay\FedaPay;
use FedaPay\Transaction;
use FedaPay\WebhookSignature;
use Illuminate\Support\Facades\Log;

class FedapayService implements OrderPaymentGateway
{
    public function isConfigured(): bool
    {
        return (string) config('services.fedapay.secret_key') !== '';
    }

    public function initiate(Order $order): string
    {
        $this->boot();
        $billing = json_decode((string) $order->billing_address, true) ?: [];
        $name = trim($billing['name'] ?? '');
        $parts = preg_split('/\s+/', $name, 2) ?: [];

        $transaction = Transaction::create([
            'description' => 'Commande ' . $order->Order_Number,
            'amount' => $order->payableAmount(),
            'currency' => ['iso' => 'XOF'],
            'callback_url' => route('payments.fedapay.return', $order->Order_Number),
            'merchant_reference' => $order->Order_Number,
            'customer' => array_filter([
                'firstname' => $parts[0] ?? null,
                'lastname' => $parts[1] ?? null,
                'email' => $billing['email'] ?? null,
            ]),
        ]);
        $order->update(['txn' => (string) $transaction->id]);

        return $transaction->generateToken()->url;
    }

    /**
     * Relit la transaction auprès de FedaPay ; null si elle est introuvable ou injoignable.
     */
    public function fetch(string $transactionId): ?VerifiedTransaction
    {
        $this->boot();
        try {
            $transaction = Transaction::retrieve($transactionId);
        } catch (\Exception $e) {
            Log::warning('fedapay.transaction_introuvable', ['transaction' => $transactionId, 'erreur' => get_class($e)]);
            return null;
        }

        return new VerifiedTransaction(
            (string) $transaction->id,
            $transaction->status === 'approved',
            (int) round((float) $transaction->amount),
            (string) ($transaction->currency->iso ?? ''),
            (string) $transaction->merchant_reference
        );
    }

    /**
     * Vérifie la signature X-FEDAPAY-SIGNATURE et renvoie l'événement décodé, ou null si elle est invalide.
     */
    public function parseWebhook(string $payload, ?string $signatureHeader): ?array
    {
        $secret = (string) config('services.fedapay.webhook_secret');
        if ($secret === '' || $signatureHeader === null || $signatureHeader === '') {
            return null;
        }
        try {
            WebhookSignature::verifyHeader($payload, $signatureHeader, $secret, 300);
        } catch (\Exception $e) {
            Log::warning('fedapay.webhook_signature_invalide');
            return null;
        }
        $event = json_decode($payload, true);

        return is_array($event) ? $event : null;
    }

    private function boot(): void
    {
        FedaPay::setApiKey(config('services.fedapay.secret_key'));
        FedaPay::setEnvironment(config('services.fedapay.environment') === 'live' ? 'live' : 'sandbox');
    }
}
