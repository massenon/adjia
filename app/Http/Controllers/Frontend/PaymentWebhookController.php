<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Http\Services\FedapayService;
use App\Http\Services\KkiapayService;
use App\Http\Services\Payments\PaymentConfirmation;
use App\Http\Services\Payments\VerifiedTransaction;
use App\Models\Admin\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Webhooks serveur à serveur (exclus du CSRF). Le contenu reçu n'est jamais cru : on s'authentifie,
 * puis on relit la transaction chez le prestataire avant de confirmer la commande.
 */
class PaymentWebhookController extends Controller
{
    private $confirmation;

    public function __construct(PaymentConfirmation $confirmation)
    {
        $this->confirmation = $confirmation;
    }

    public function fedapay(Request $request, FedapayService $fedapay)
    {
        $event = $fedapay->parseWebhook($request->getContent(), $request->header('X-FEDAPAY-SIGNATURE'));
        if ($event === null) {
            return response()->json(['message' => 'Signature invalide.'], 400);
        }
        $transactionId = $event['entity']['id'] ?? null;
        if (($event['name'] ?? '') === 'transaction.approved' && $transactionId) {
            $this->settle(FEDAPAY, $fedapay->fetch((string) $transactionId));
        }

        return response()->json(['message' => 'OK']);
    }

    public function kkiapay(Request $request, KkiapayService $kkiapay)
    {
        if (!$kkiapay->isWebhookAuthentic($request->header('x-kkiapay-secret'))) {
            Log::warning('kkiapay.webhook_secret_invalide');
            return response()->json(['message' => 'Secret invalide.'], 401);
        }
        $transactionId = (string) $request->input('transactionId');
        if (preg_match('/^[A-Za-z0-9_\-]{1,100}$/', $transactionId)) {
            $this->settle(KKIAPAY, $kkiapay->fetch($transactionId));
        }

        return response()->json(['message' => 'OK']);
    }

    /**
     * Retrouve la commande par la référence renvoyée par le prestataire, puis la confirme.
     */
    private function settle(string $method, ?VerifiedTransaction $transaction): void
    {
        if ($transaction === null) {
            return;
        }
        $order = Order::where('Order_Number', $transaction->reference)->where('Payment_Method', $method)->first();
        if ($order === null) {
            Log::warning('paiement.webhook_commande_inconnue', ['mode' => $method, 'transaction' => $transaction->id]);
            return;
        }
        $this->confirmation->confirm($order, $method, $transaction);
    }
}
