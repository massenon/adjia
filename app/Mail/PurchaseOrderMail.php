<?php

namespace App\Mail;

use App\Models\Stock\BonCommande;
use App\Services\Stock\PurchaseOrderPdf;
use App\Support\Emails\EmailBrand;
use App\Support\Facturation\Money;
use App\Support\Stock\Qty;

/** Envoi d'un bon de commande à un fournisseur (PDF joint). Message de service : pas de désinscription. */
class PurchaseOrderMail extends BrandedMail
{
    public function __construct(public BonCommande $bon)
    {
    }

    protected function template(): string
    {
        return 'bon-commande';
    }

    protected function subjectLine(): string
    {
        return 'Bon de commande ' . $this->bon->numero . ' - ' . EmailBrand::current()->name;
    }

    protected function preheader(): string
    {
        return 'Notre bon de commande est joint à ce message au format PDF.';
    }

    protected function data(): array
    {
        $bon = $this->bon;

        return [
            'contact' => trim((string) $bon->fournisseur->contact),
            'numero' => $bon->numero,
            'total' => Money::fcfa($bon->total),
            'livraison' => $bon->date_livraison_prevue?->format('d/m/Y'),
            'lignes' => $bon->lignes->map(fn ($l) => ['designation' => $l->designation, 'quantite' => Qty::format($l->quantite_commandee) . ' ' . $l->unite, 'prix' => Money::fcfa($l->prix_unitaire)])->all(),
        ];
    }

    /** Le PDF est généré à l'envoi : il reflète toujours l'état du bon. */
    public function build()
    {
        $pdf = app(PurchaseOrderPdf::class);

        return parent::build()->attachData($pdf->rendre($this->bon), $pdf->nomFichier($this->bon), ['mime' => 'application/pdf']);
    }
}
