<?php

namespace App\Services\Emails;

use App\Mail\ReviewRequestMail;
use App\Models\Admin\Order;
use Carbon\CarbonInterface;
use App\Support\Emails\OrderSummary;

/**
 * Demande d'avis : un seul e-mail par commande, quelques jours après sa livraison.
 */
class ReviewRequester
{
    /** Délai après la livraison, et ancienneté maximale de la commande (au-delà, la demande n'a plus de sens). */
    public const DELAY_DAYS = 3;
    public const MAX_AGE_DAYS = 60;

    public function __construct(private SafeMailer $mailer)
    {
    }

    /** Retourne le nombre d'e-mails envoyés. */
    public function run(CarbonInterface $now): int
    {
        $sent = 0;
        Order::where('Order_Status', ORDER_DELIVERED)
            ->whereNull('review_requested_at')
            ->where('updated_at', '<=', $now->copy()->subDays(self::DELAY_DAYS))
            ->where('updated_at', '>=', $now->copy()->subDays(self::MAX_AGE_DAYS))
            ->orderBy('id')
            ->each(function (Order $order) use ($now, &$sent) {
                // Marquage atomique avant l'envoi : jamais deux demandes pour la même commande.
                $claimed = Order::whereKey($order->id)->whereNull('review_requested_at')->update(['review_requested_at' => $now]);
                if ($claimed === 1 && $this->mailer->send((new OrderSummary($order))->email(), new ReviewRequestMail($order))) {
                    $sent++;
                }
            });

        return $sent;
    }
}
