<?php

namespace App\Http\Services\Payments;

use App\Models\Admin\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Seul point d'entrée pour marquer une commande « payée » après vérification
 * auprès du prestataire : statut, montant, devise XOF et référence de commande.
 */
class PaymentConfirmation
{
    public const CONFIRMED = 'confirmed';
    public const ALREADY_PAID = 'already_paid';
    public const REJECTED = 'rejected';

    /**
     * @param string $method Constante de mode de paiement (FEDAPAY, KKIAPAY)
     */
    public function confirm(Order $order, string $method, VerifiedTransaction $tx): string
    {
        $mismatch = $this->mismatch($order, $method, $tx);
        if ($mismatch !== null) {
            Log::warning('paiement.rejete', ['commande' => $order->Order_Number, 'mode' => $method, 'raison' => $mismatch]);
            return self::REJECTED;
        }

        return DB::transaction(function () use ($order, $method, $tx) {
            $locked = Order::whereKey($order->id)->lockForUpdate()->first();
            if ($locked->isPaid()) {
                return self::ALREADY_PAID;
            }
            $locked->update(['Payment_Status' => PAYMENT_SUCCESS, 'txn' => $tx->id]);
            Log::info('paiement.confirme', ['commande' => $locked->Order_Number, 'mode' => $method, 'transaction' => $tx->id]);
            return self::CONFIRMED;
        });
    }

    /**
     * Renvoie la raison du refus, ou null si la transaction correspond bien à la commande.
     */
    private function mismatch(Order $order, string $method, VerifiedTransaction $tx): ?string
    {
        if ($order->Payment_Method !== $method) {
            return 'mode_different';
        }
        if (!$tx->paid) {
            return 'non_payee';
        }
        if ($tx->currency !== 'XOF') {
            return 'devise';
        }
        if ($tx->amount !== $order->payableAmount()) {
            return 'montant';
        }
        if (!hash_equals($order->Order_Number, $tx->reference)) {
            return 'reference';
        }
        $alreadyUsed = Order::where('txn', $tx->id)->where('id', '!=', $order->id)->where('Payment_Status', PAYMENT_SUCCESS)->exists();
        return $alreadyUsed ? 'transaction_deja_utilisee' : null;
    }
}
