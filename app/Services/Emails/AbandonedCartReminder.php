<?php

namespace App\Services\Emails;

use App\Mail\AbandonedCartMail;
use App\Models\AbandonedCart;
use App\Models\Admin\Order;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Séquence de relance des paniers abandonnés (commande artisan `adjia:relance-paniers`, toutes les 15 minutes).
 *
 * Garanties : une étape à la fois, 3 e-mails au plus par panier, arrêt dès qu'une commande est payée ou que le
 * client se désinscrit, et « au plus une fois » (le compteur est incrémenté avant l'envoi, sous verrou de ligne).
 */
class AbandonedCartReminder
{
    /** Délai, depuis la dernière activité du panier, avant chaque étape (en heures). */
    public const DELAYS_HOURS = [1 => 1, 2 => 24, 3 => 72];

    /** Écart minimal entre deux e-mails (évite une rafale si la tâche planifiée a été arrêtée). */
    public const MIN_GAP_HOURS = 12;

    /** Au-delà, un panier sans réaction est clos. */
    public const EXPIRY_DAYS = 10;

    public function __construct(
        private AbandonedCartService $carts,
        private AbandonedCartCrm $crm,
        private SafeMailer $mailer,
        private EmailOptOutService $optOuts,
    ) {
    }

    /** @return array{recovered: int, sent: int, crm: int, expired: int} */
    public function run(CarbonInterface $now): array
    {
        $stats = ['recovered' => 0, 'sent' => 0, 'crm' => 0, 'expired' => 0];

        AbandonedCart::where('status', AbandonedCart::STATUS_ACTIVE)->orderBy('id')->each(function (AbandonedCart $cart) use ($now, &$stats) {
            if ($this->hasPaidOrder($cart)) {
                $this->carts->markRecovered($cart);
                $stats['recovered']++;

                return;
            }
            if ($cart->last_activity_at->lte($now->copy()->subDays(self::EXPIRY_DAYS))) {
                $cart->update(['status' => AbandonedCart::STATUS_EXPIRED]);
                $stats['expired']++;

                return;
            }
            if ($this->optOuts->isOptedOut($cart->email)) {
                $cart->update(['status' => AbandonedCart::STATUS_UNSUBSCRIBED, 'unsubscribed_at' => $now]);

                return;
            }
            if ($cart->last_activity_at->lte($now->copy()->subHours(self::DELAYS_HOURS[1])) && $this->crm->schedule($cart)) {
                $stats['crm']++;
            }
            if ($this->sendDueEmail($cart, $now)) {
                $stats['sent']++;
            }
        });

        return $stats;
    }

    /** Vrai si une commande payée met fin à la relance (celle du panier, ou une autre du même client depuis). */
    private function hasPaidOrder(AbandonedCart $cart): bool
    {
        $paid = Order::where('Payment_Status', PAYMENT_SUCCESS);

        return (clone $paid)->where('id', $cart->order_id ?? 0)->exists()
            || ($cart->user_id && (clone $paid)->where('User_Id', $cart->user_id)->where('created_at', '>=', $cart->created_at)->exists())
            || ($cart->email && (clone $paid)->where('billing_address', 'like', '%"email":"' . addcslashes($cart->email, '%_\\') . '"%')
                ->where('created_at', '>=', $cart->created_at)->exists());
    }

    private function sendDueEmail(AbandonedCart $cart, CarbonInterface $now): bool
    {
        $step = $cart->emails_sent + 1;
        if (! $cart->email || $step > AbandonedCart::MAX_EMAILS || ! $this->isDue($cart, $step, $now) || ! $this->isRemindable($cart)) {
            return false;
        }

        // Réservation de l'étape sous verrou : deux exécutions simultanées ne peuvent pas envoyer deux fois.
        $claimed = DB::transaction(function () use ($cart, $step, $now) {
            $locked = AbandonedCart::whereKey($cart->id)->lockForUpdate()->first();
            if ($locked === null || ! $locked->isActive() || $locked->emails_sent !== $step - 1) {
                return null;
            }
            $locked->update(['emails_sent' => $step, 'last_email_at' => $now]);

            return $locked;
        });

        return $claimed !== null && $this->mailer->send($claimed->email, new AbandonedCartMail($claimed, $step));
    }

    private function isDue(AbandonedCart $cart, int $step, CarbonInterface $now): bool
    {
        if ($cart->last_activity_at->gt($now->copy()->subHours(self::DELAYS_HOURS[$step]))) {
            return false;
        }

        return $cart->last_email_at === null || $cart->last_email_at->lte($now->copy()->subHours(self::MIN_GAP_HOURS));
    }

    /**
     * Un panier lié à une commande n'est relancé par e-mail que si la commande attend un paiement en ligne
     * (FedaPay, KKiaPay) : WhatsApp, virement et paiement à la livraison sont suivis par l'équipe.
     */
    private function isRemindable(AbandonedCart $cart): bool
    {
        if ($cart->order_id === null) {
            return true;
        }
        $order = $cart->order;

        return $order !== null && ! $order->isPaid()
            && (int) $order->Order_Status !== ORDER_CANCELLED
            && in_array($order->Payment_Method, [FEDAPAY, KKIAPAY], true);
    }
}
