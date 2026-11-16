<?php

namespace App\Mail;

use App\Models\FormationInscription;
use App\Support\Emails\EmailBrand;

/** Accusé de réception d'une demande d'inscription à une formation. */
class FormationInscriptionMail extends BrandedMail
{
    public function __construct(public FormationInscription $inscription)
    {
    }

    protected function template(): string
    {
        return 'inscription-formation';
    }

    protected function subjectLine(): string
    {
        return 'Votre demande d’inscription : ' . $this->inscription->formation->titre;
    }

    protected function preheader(): string
    {
        return 'Nous avons bien reçu votre demande et revenons vers vous rapidement.';
    }

    protected function data(): array
    {
        $brand = EmailBrand::current();
        $i = $this->inscription;
        $f = $i->formation;

        return [
            'firstName' => trim(explode(' ', trim((string) $i->nom))[0]),
            'formation' => $f->titre,
            'duree' => $f->duree(),
            'lieu' => $f->lieu,
            'prix' => $f->prix ? number_format($f->prix, 0, ',', ' ') . ' FCFA' : null,
            'session' => $i->session ? $i->session->date_debut->locale('fr')->translatedFormat('j F Y') : null,
            'ctaUrl' => $brand->whatsappUrl('Bonjour, j’ai demandé mon inscription à la formation « ' . $f->titre . ' ».') ?? $brand->siteUrl,
            'ctaLabel' => $brand->whatsappUrl() ? 'Échanger sur WhatsApp' : 'Visiter le site',
        ];
    }
}
