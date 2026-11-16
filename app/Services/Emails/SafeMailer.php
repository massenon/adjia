<?php

namespace App\Services\Emails;

use App\Mail\BrandedMail;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Point d'envoi unique : n'écrit qu'à une adresse valide, respecte la désinscription pour les
 * messages commerciaux et ne laisse jamais une erreur d'envoi interrompre le parcours client.
 */
class SafeMailer
{
    public function __construct(private EmailOptOutService $optOuts)
    {
    }

    public function send(?string $to, BrandedMail $mail): bool
    {
        $to = EmailOptOutService::normalize($to);
        if (! filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return false;
        }
        if ($mail->isCommercial() && $this->optOuts->isOptedOut($to)) {
            return false;
        }

        try {
            Mail::to($to)->send($mail->withRecipient($to));

            return true;
        } catch (\Throwable $e) {
            Log::error('email.envoi_impossible', ['mail' => class_basename($mail), 'erreur' => get_class($e)]);

            return false;
        }
    }
}
