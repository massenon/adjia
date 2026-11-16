<?php

namespace App\Mail;

use App\Models\DevisDemande;
use App\Support\Emails\EmailBrand;
use App\Support\Quote\QuoteServices;

/** Accusé de réception d'une demande de devis (envoyé seulement si le visiteur a donné son e-mail). */
class DevisAccuseMail extends BrandedMail
{
    public function __construct(public DevisDemande $demande, public string $nom)
    {
    }

    protected function template(): string
    {
        return 'accuse-devis';
    }

    protected function subjectLine(): string
    {
        return 'Votre demande de devis : ' . QuoteServices::label($this->demande->service);
    }

    protected function preheader(): string
    {
        return 'Nous avons bien reçu votre demande et revenons vers vous rapidement.';
    }

    protected function data(): array
    {
        $brand = EmailBrand::current();
        $d = $this->demande;
        $service = QuoteServices::label($d->service);

        return [
            'firstName' => trim(explode(' ', trim($this->nom))[0]),
            'service' => $service,
            'produit' => $d->produit,
            'dimensions' => $d->dimensions,
            'messageText' => (string) $d->message,
            'ctaUrl' => $brand->whatsappUrl('Bonjour, j’ai envoyé une demande de devis (' . $service . ') depuis le site.') ?? $brand->siteUrl,
            'ctaLabel' => $brand->whatsappUrl() ? 'Échanger sur WhatsApp' : 'Visiter le site',
        ];
    }
}
