<?php

namespace App\Services\Emails;

use App\Models\AbandonedCart;
use App\Models\Crm\Client;
use App\Models\Crm\Relance;
use App\Support\Crm\PhoneNumber;

/**
 * Crée dans le CRM la relance « WhatsApp » à traiter par un humain pour un panier abandonné
 * dont on connaît le téléphone. Idempotent : une seule relance par panier.
 */
class AbandonedCartCrm
{
    public function schedule(AbandonedCart $cart): ?Relance
    {
        if ($cart->crm_relance_id || ! PhoneNumber::normalize($cart->phone)) {
            return null;
        }

        $client = $this->findOrCreateClient($cart);
        $lines = collect($cart->items)->map(fn ($i) => $i['qty'] . ' x ' . $i['name'])->implode(', ');
        $name = $cart->firstName();

        $relance = Relance::create([
            'client_id' => $client->id,
            'canal' => 'whatsapp',
            'echeance' => $cart->last_activity_at->copy()->addDay()->max(now()),
            'statut' => 'a_faire',
            'message' => 'Bonjour' . ($name !== '' ? ' ' . $name : '') . ', c’est ADJIA Company. Vous avez laissé des articles dans votre panier (' . $lines . ').'
                . ' Puis-je vous aider à finaliser votre commande ou à préparer un devis ?',
        ]);
        $cart->update(['crm_relance_id' => $relance->id]);

        return $relance;
    }

    private function findOrCreateClient(AbandonedCart $cart): Client
    {
        $phones = array_values(array_unique(array_filter([
            PhoneNumber::normalize($cart->phone),
            '+' . PhoneNumber::international($cart->phone),
        ])));

        $client = Client::where(function ($q) use ($phones, $cart) {
            $q->whereIn('telephone', $phones)->orWhereIn('whatsapp', $phones);
            if ($cart->email) {
                $q->orWhere('email', $cart->email);
            }
        })->first();

        return $client ?? Client::create([
            'nom' => $cart->name ?: 'Visiteur de la boutique',
            'telephone' => $cart->phone,
            'email' => $cart->email,
            'source' => 'site',
            'statut' => 'prospect',
            'user_id' => $cart->user_id,
        ]);
    }
}
