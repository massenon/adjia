<?php

namespace App\Mail;

use App\Models\Admin\Order;
use App\Support\Emails\Fcfa;
use App\Support\Emails\OrderSummary;

/** Reçu de paiement : envoyé quand la commande passe au statut « payée ». */
class PaymentReceivedMail extends BrandedMail
{
    public function __construct(public Order $order)
    {
    }

    protected function template(): string
    {
        return 'paiement-recu';
    }

    protected function subjectLine(): string
    {
        return 'Paiement reçu pour la commande ' . $this->order->Order_Number;
    }

    protected function preheader(): string
    {
        return 'Votre règlement est bien enregistré : nous lançons la suite.';
    }

    protected function data(): array
    {
        $summary = new OrderSummary($this->order);
        [$ctaUrl, $ctaLabel] = $summary->ctaFor('Suivre ma commande');

        return [
            'order' => $this->order,
            'firstName' => $summary->firstName(),
            'amount' => Fcfa::format($this->order->Grand_Total),
            'items' => $summary->items(),
            'totals' => $summary->totals(),
            'ctaUrl' => $ctaUrl,
            'ctaLabel' => $ctaLabel,
        ];
    }
}
