<?php

namespace App\Mail;

use App\Support\Emails\EmailBrand;

/** Bienvenue envoyé après l'inscription à la newsletter. */
class NewsletterWelcomeMail extends BrandedMail
{
    public function isCommercial(): bool
    {
        return true;
    }

    protected function template(): string
    {
        return 'bienvenue-newsletter';
    }

    protected function subjectLine(): string
    {
        return 'Bienvenue chez ' . EmailBrand::current()->name;
    }

    protected function preheader(): string
    {
        return 'Votre inscription est confirmée.';
    }

    protected function data(): array
    {
        $brand = EmailBrand::current();

        return [
            'ctaUrl' => $brand->siteUrl,
            'quoteUrl' => $brand->whatsappUrl('Bonjour, j’ai un projet et je souhaite un devis.'),
        ];
    }
}
