<?php

namespace App\Http\Services\Payments;

use App\Models\Admin\Order;

/**
 * Moyen de paiement rattaché à une commande déjà enregistrée (statut « en attente »).
 */
interface OrderPaymentGateway
{
    /**
     * Les clés / réglages nécessaires sont-ils présents ?
     */
    public function isConfigured(): bool;

    /**
     * Prépare le paiement de la commande et renvoie l'URL vers laquelle rediriger le client.
     */
    public function initiate(Order $order): string;
}
