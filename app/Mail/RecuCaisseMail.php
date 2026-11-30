<?php

namespace App\Mail;

use App\Models\Caisse\Vente;
use App\Services\Caisse\ReceiptRenderer;
use App\Services\Facturation\DocumentPresenter;
use App\Support\Emails\EmailBrand;
use App\Support\Facturation\Money;

/** Reçu de caisse envoyé au client : reçu court en PDF joint et lien signé vers la facture pro forma. Message de service (pas de désinscription). */
class RecuCaisseMail extends BrandedMail
{
    public function __construct(public Vente $vente, public string $lien)
    {
    }

    protected function template(): string
    {
        return 'recu-caisse';
    }

    protected function subjectLine(): string
    {
        return 'Votre reçu ' . $this->vente->reference() . ' - ' . EmailBrand::current()->name;
    }

    protected function preheader(): string
    {
        return 'Merci pour votre achat : votre reçu est joint à ce message au format PDF.';
    }

    protected function data(): array
    {
        $v = $this->vente;

        return [
            'firstName' => trim(explode(' ', trim((string) $v->client_nom))[0]),
            'ticket' => $v->reference(),
            'facture' => $v->document->numero,
            'montant' => Money::fcfa($v->total_ttc),
            'mention' => app(DocumentPresenter::class)->mention($v->document),
            'ctaUrl' => $this->lien,
            'ctaLabel' => 'Consulter la facture pro forma',
            'whatsappUrl' => EmailBrand::current()->whatsappUrl('Bonjour, je vous écris au sujet du ticket ' . $v->reference() . '.'),
        ];
    }

    /** Le PDF est généré à l'envoi. */
    public function build()
    {
        return parent::build()->attachData(app(ReceiptRenderer::class)->recuPdf($this->vente), 'recu-' . $this->vente->reference() . '.pdf', ['mime' => 'application/pdf']);
    }
}
