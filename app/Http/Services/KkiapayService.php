<?php

namespace App\Http\Services;

use App\Http\Services\Payments\OrderPaymentGateway;
use App\Http\Services\Payments\VerifiedTransaction;
use App\Models\Admin\Order;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * KKiaPay : le paiement se fait via le widget JavaScript officiel ; le serveur
 * ne fait jamais confiance au navigateur et relit la transaction par l'API REST.
 */
class KkiapayService implements OrderPaymentGateway
{
    public function isConfigured(): bool
    {
        foreach (['public_key', 'private_key', 'secret'] as $key) {
            if ((string) config("services.kkiapay.$key") === '') {
                return false;
            }
        }

        return true;
    }

    public function initiate(Order $order): string
    {
        return route('payments.kkiapay.pay', $order->Order_Number);
    }

    public function isSandbox(): bool
    {
        return (bool) config('services.kkiapay.sandbox');
    }

    /**
     * Relit la transaction auprès de KKiaPay (POST /api/v1/transactions/status) ; null si introuvable.
     * La devise de KKiaPay est toujours le XOF. La référence est la donnée `data` transmise au widget.
     */
    public function fetch(string $transactionId): ?VerifiedTransaction
    {
        $base = $this->isSandbox() ? 'https://api-sandbox.kkiapay.me' : 'https://api.kkiapay.me';
        try {
            $response = Http::timeout(15)->withHeaders([
                'x-api-key' => config('services.kkiapay.public_key'),
                'x-private-key' => config('services.kkiapay.private_key'),
                'x-secret-key' => config('services.kkiapay.secret'),
            ])->acceptJson()->post("$base/api/v1/transactions/status", ['transactionId' => $transactionId]);
        } catch (\Exception $e) {
            Log::warning('kkiapay.api_injoignable', ['erreur' => get_class($e)]);
            return null;
        }
        if (!$response->successful() || !is_array($response->json())) {
            Log::warning('kkiapay.transaction_introuvable', ['transaction' => $transactionId, 'http' => $response->status()]);
            return null;
        }
        $body = $response->json();
        $reference = $body['stateData'] ?? '';

        return new VerifiedTransaction(
            $transactionId,
            ($body['status'] ?? '') === 'SUCCESS',
            (int) round((float) ($body['amount'] ?? 0)),
            'XOF',
            is_scalar($reference) ? trim((string) $reference, " \t\n\r\0\x0B\"") : ''
        );
    }

    /**
     * Le webhook KKiaPay porte le secret configuré au tableau de bord dans x-kkiapay-secret.
     */
    public function isWebhookAuthentic(?string $headerSecret): bool
    {
        $secret = (string) config('services.kkiapay.secret');

        return $secret !== '' && $headerSecret !== null && hash_equals($secret, $headerSecret);
    }
}
