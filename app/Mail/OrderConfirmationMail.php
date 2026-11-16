<?php

namespace App\Mail;

use App\Models\Admin\Order;
use App\Support\Emails\OrderSummary;

/** Accusé de réception envoyé dès que la commande est enregistrée. */
class OrderConfirmationMail extends BrandedMail
{
    public function __construct(public Order $order)
    {
    }

    protected function template(): string
    {
        return 'confirmation-commande';
    }

    protected function subjectLine(): string
    {
        return 'Commande ' . $this->order->Order_Number . ' bien reçue';
    }

    protected function preheader(): string
    {
        return 'Merci pour votre confiance. Voici le récapitulatif et la suite.';
    }

    protected function data(): array
    {
        $summary = new OrderSummary($this->order);
        [$ctaUrl, $ctaLabel] = $summary->ctaFor('Voir mes commandes');

        return [
            'order' => $this->order,
            'firstName' => $summary->firstName(),
            'items' => $summary->items(),
            'totals' => $summary->totals(),
            'paymentLabel' => $summary->paymentLabel(),
            'awaitingPayment' => ! $this->order->isPaid(),
            'ctaUrl' => $ctaUrl,
            'ctaLabel' => $ctaLabel,
        ];
    }
}
