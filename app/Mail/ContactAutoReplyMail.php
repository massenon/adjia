<?php

namespace App\Mail;

use App\Models\Front\Contactus;
use App\Support\Emails\EmailBrand;

/** Accusé de réception du formulaire de contact / demande de devis. */
class ContactAutoReplyMail extends BrandedMail
{
    public function __construct(public Contactus $contact)
    {
    }

    protected function template(): string
    {
        return 'reponse-contact';
    }

    protected function subjectLine(): string
    {
        return 'Nous avons bien reçu votre message';
    }

    protected function preheader(): string
    {
        return 'Votre demande est entre de bonnes mains.';
    }

    protected function data(): array
    {
        $brand = EmailBrand::current();

        return [
            'firstName' => trim((string) $this->contact->FirstName),
            'messageText' => (string) $this->contact->Message,
            'ctaUrl' => $brand->whatsappUrl('Bonjour, je vous ai écrit via le site et je souhaite échanger sur mon projet.') ?? $brand->siteUrl,
            'ctaLabel' => $brand->whatsappUrl() ? 'Échanger sur WhatsApp' : 'Visiter la boutique',
        ];
    }
}
