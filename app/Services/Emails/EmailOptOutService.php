<?php

namespace App\Services\Emails;

use App\Models\AbandonedCart;
use App\Models\Crm\Client;
use App\Models\EmailOptout;

/**
 * Désinscription des messages commerciaux (relances de panier, demandes d'avis, newsletter).
 * Les e-mails de service d'une commande (confirmation, paiement, suivi) ne sont pas concernés.
 */
class EmailOptOutService
{
    public static function normalize(?string $email): string
    {
        return mb_strtolower(trim((string) $email));
    }

    public function isOptedOut(?string $email): bool
    {
        $email = self::normalize($email);

        return $email !== '' && EmailOptout::where('email', $email)->exists();
    }

    /** Idempotent : arrête les relances en cours et retire le consentement newsletter du CRM. */
    public function optOut(string $email): void
    {
        $email = self::normalize($email);
        if ($email === '') {
            return;
        }

        EmailOptout::firstOrCreate(['email' => $email]);

        AbandonedCart::where('email', $email)->where('status', AbandonedCart::STATUS_ACTIVE)->update([
            'status' => AbandonedCart::STATUS_UNSUBSCRIBED,
            'unsubscribed_at' => now(),
        ]);

        Client::where('email', $email)->where('consentement_newsletter', true)->update(['consentement_newsletter' => false]);
    }
}
