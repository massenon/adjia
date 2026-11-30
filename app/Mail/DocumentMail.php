<?php

namespace App\Mail;

use App\Models\Facturation\Document;
use App\Services\Facturation\DocumentPresenter;
use App\Services\Facturation\PdfRenderer;
use App\Support\Emails\EmailBrand;
use App\Support\Facturation\Money;

/**
 * Envoi d'un devis, d'une facture pro forma ou d'un avoir (PDF joint, lien client signé), ou relance d'une facture pro forma impayée.
 * Message de service : pas de désinscription.
 */
class DocumentMail extends BrandedMail
{
    public const ENVOI = 'envoi';
    public const RELANCE = 'relance';

    public function __construct(public Document $document, public string $lien, public string $mode = self::ENVOI)
    {
    }

    protected function template(): string
    {
        return 'document';
    }

    protected function subjectLine(): string
    {
        $d = $this->document;
        if ($this->mode === self::RELANCE) {
            return 'Rappel : facture pro forma ' . $d->numero . ' en attente de règlement';
        }

        return $d->libelleType() . ' ' . $d->numero . ' - ' . EmailBrand::current()->name;
    }

    protected function preheader(): string
    {
        return $this->mode === self::RELANCE
            ? 'Votre facture pro forma reste à régler : montant et coordonnées de paiement à l’intérieur.'
            : 'Votre document est joint à ce message au format PDF.';
    }

    protected function data(): array
    {
        $d = $this->document;
        $brand = EmailBrand::current();

        return [
            'firstName' => trim(explode(' ', trim($d->client_nom))[0]),
            'mode' => $this->mode,
            'typeLabel' => mb_strtolower($d->libelleType()),
            'numero' => $d->numero,
            'montant' => Money::fcfa($this->mode === self::RELANCE ? $d->solde() : $d->total_ttc),
            'echeance' => $d->estDevis() ? $d->validite_jusqu_au?->format('d/m/Y') : $d->date_echeance?->format('d/m/Y'),
            'estDevis' => $d->estDevis(),
            'mention' => app(DocumentPresenter::class)->mention($d),
            'ctaUrl' => $this->lien,
            'ctaLabel' => $d->estDevis() ? 'Consulter et accepter le devis' : 'Consulter la ' . mb_strtolower($d->libelleType()),
            'whatsappUrl' => $brand->whatsappUrl('Bonjour, je vous écris au sujet du document ' . $d->numero . '.'),
        ];
    }

    /** Le PDF est généré à l'envoi (et non à la mise en file) : il reflète toujours l'état du document. */
    public function build()
    {
        $pdf = app(PdfRenderer::class);

        return parent::build()->attachData($pdf->rendre($this->document), $pdf->nomFichier($this->document), ['mime' => 'application/pdf']);
    }
}
