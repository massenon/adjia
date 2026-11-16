<?php

namespace App\Observers;

use App\Mail\OrderStatusMail;
use App\Mail\PaymentReceivedMail;
use App\Models\AbandonedCart;
use App\Models\Admin\Order;
use App\Services\Emails\AbandonedCartService;
use App\Services\Emails\SafeMailer;
use App\Support\Emails\OrderSummary;

/**
 * E-mails de service envoyés quand une commande change : paiement reçu, puis fabrication / expédition / livraison.
 * (La confirmation de commande est envoyée par le tunnel de commande, une fois les lignes enregistrées.)
 */
class OrderEmailObserver
{
    public function __construct(private SafeMailer $mailer, private AbandonedCartService $carts)
    {
    }

    public function updated(Order $order): void
    {
        $to = (new OrderSummary($order))->email();

        if ($order->wasChanged('Payment_Status') && $order->isPaid()) {
            $this->mailer->send($to, new PaymentReceivedMail($order));
            AbandonedCart::where('order_id', $order->id)->get()->each(fn ($cart) => $this->carts->markRecovered($cart));
        }

        if ($order->wasChanged('Order_Status') && OrderStatusMail::handles((int) $order->Order_Status)) {
            $this->mailer->send($to, new OrderStatusMail($order, (int) $order->Order_Status));
        }
    }
}
