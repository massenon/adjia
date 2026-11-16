<?php

namespace App\Mail;

use App\Models\Admin\Order;
use App\Support\Emails\OrderSummary;
use InvalidArgumentException;

/** Suivi de commande : en fabrication, expédiée, livrée (ORDER_PROCESSING, ORDER_SHIPPED, ORDER_DELIVERED). */
class OrderStatusMail extends BrandedMail
{
    /** Statuts notifiés au client : objet, titre, phrase d'accroche, étape atteinte dans le suivi. */
    public const STATUSES = [
        ORDER_PROCESSING => [
            'subject' => 'Votre commande %s est en fabrication',
            'title' => 'Votre commande est entre les mains de notre atelier.',
            'lead' => 'Nous la fabriquons avec soin. Vous recevrez un message dès son départ.',
            'step' => 2,
        ],
        ORDER_SHIPPED => [
            'subject' => 'Votre commande %s est expédiée',
            'title' => 'Votre commande est en route.',
            'lead' => 'Elle a quitté notre atelier. Gardez votre téléphone à portée de main : le livreur peut vous appeler.',
            'step' => 3,
        ],
        ORDER_DELIVERED => [
            'subject' => 'Votre commande %s est livrée',
            'title' => 'Votre commande est livrée.',
            'lead' => 'Nous espérons qu’elle vous plaît. Si quelque chose ne vous convient pas, répondez-nous : nous chercherons une solution avec vous.',
            'step' => 4,
        ],
    ];

    public function __construct(public Order $order, public int $status)
    {
        if (! self::handles($status)) {
            throw new InvalidArgumentException('Statut de commande non notifié : ' . $status);
        }
    }

    public static function handles(int $status): bool
    {
        return isset(self::STATUSES[$status]);
    }

    protected function template(): string
    {
        return 'statut-commande';
    }

    protected function subjectLine(): string
    {
        return sprintf(self::STATUSES[$this->status]['subject'], $this->order->Order_Number);
    }

    protected function preheader(): string
    {
        return self::STATUSES[$this->status]['title'];
    }

    protected function data(): array
    {
        $summary = new OrderSummary($this->order);
        [$ctaUrl, $ctaLabel] = $summary->ctaFor('Voir ma commande');
        $config = self::STATUSES[$this->status];

        return [
            'order' => $this->order,
            'firstName' => $summary->firstName(),
            'title' => $config['title'],
            'lead' => $config['lead'],
            'currentStep' => $config['step'],
            'steps' => ['Commande enregistrée', 'En fabrication', 'Expédiée', 'Livrée'],
            'items' => $summary->items(),
            'totals' => array_slice($summary->totals(), -1),
            'ctaUrl' => $ctaUrl,
            'ctaLabel' => $ctaLabel,
        ];
    }
}
