<?php

namespace App\Services\Chat;

use App\Models\Admin\Order;

/**
 * Suivi de commande pour l'assistant, en lecture seule. Une commande n'est révélée que si le numéro ET le téléphone
 * (ou l'e-mail) saisis correspondent à ceux de la commande. Les deux cas d'échec (numéro inconnu, contact différent)
 * sont indiscernables : même résultat null, aucune énumération possible. Seuls statut, paiement, date, total et nombre
 * d'articles sont renvoyés, jamais d'autre donnée personnelle.
 */
class OrderLookupService
{
    private const STATUTS = [
        ORDER_PENDING => 'En attente de traitement', ORDER_PROCESSING => 'En préparation', ORDER_SHIPPED => 'Expédiée',
        ORDER_DELIVERED => 'Livrée', ORDER_CANCELLED => 'Annulée', ORDER_RETURN => 'Retournée',
        ORDER_NOT_PAYMENT_YET => 'En attente de paiement', ORDER_DELIVERED_FAILED => 'Livraison non aboutie',
    ];

    /** @return array{numero: string, statut: string, paiement: string, date: string, total: string, articles: int}|null */
    public function trouver(string $numero, string $contact): ?array
    {
        $numero = trim(mb_substr($numero, 0, 40));
        $contact = trim(mb_substr($contact, 0, 120));
        $commande = $numero === '' ? null : Order::with('user:id,email,Number')->withCount('order_details')->where('Order_Number', $numero)->first();
        $correspond = $this->contactCorrespond($commande, $contact);

        if (! $commande || ! $correspond) {
            return null;
        }

        return [
            'numero' => (string) $commande->Order_Number,
            'statut' => self::STATUTS[(int) $commande->Order_Status] ?? 'En cours de traitement',
            'paiement' => (int) $commande->Payment_Status === PAYMENT_SUCCESS ? 'Payée' : 'Paiement non confirmé',
            'date' => $commande->created_at?->format('d/m/Y') ?? '',
            'total' => number_format((float) $commande->Grand_Total, 0, ',', ' ') . ' FCFA',
            'articles' => (int) $commande->order_details_count,
        ];
    }

    private function contactCorrespond(?Order $commande, string $contact): bool
    {
        // Même travail dans tous les cas : le résultat ne dépend pas de l'existence du numéro.
        $adresse = json_decode((string) $commande?->billing_address, true) ?: [];
        $emails = array_filter([mb_strtolower((string) ($adresse['email'] ?? '')), mb_strtolower((string) $commande?->user?->email)]);
        $telephones = array_filter([$this->chiffres((string) ($adresse['phone'] ?? '')), $this->chiffres((string) $commande?->user?->Number)]);

        if ($commande === null || $contact === '') {
            return false;
        }
        if (str_contains($contact, '@')) {
            return in_array(mb_strtolower($contact), $emails, true);
        }
        $saisi = $this->chiffres($contact);
        if (strlen($saisi) < 8) {
            return false;
        }
        foreach ($telephones as $tel) {
            if (strlen($tel) >= 8 && hash_equals($tel, $saisi)) {
                return true;
            }
        }

        return false;
    }

    /** Les 8 derniers chiffres : insensible à l'indicatif pays et aux séparateurs. */
    private function chiffres(string $valeur): string
    {
        return substr(preg_replace('/\D+/', '', $valeur) ?? '', -8);
    }
}
