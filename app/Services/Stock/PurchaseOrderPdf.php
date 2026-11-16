<?php

namespace App\Services\Stock;

use App\Models\Stock\BonCommande;
use App\Services\Facturation\DocumentPresenter;
use App\Services\Facturation\Parametres;
use App\Services\Facturation\PdfRenderer;

/** PDF d'un bon de commande fournisseur, rendu par le moteur dompdf de la Facturation (identité de la société = paramètres de facturation). */
class PurchaseOrderPdf
{
    public function __construct(private PdfRenderer $moteur, private Parametres $parametres, private DocumentPresenter $presentateur)
    {
    }

    public function rendre(BonCommande $bon): string
    {
        $bon->loadMissing('fournisseur', 'lignes', 'emplacement');
        $societe = $this->parametres->societe();

        return $this->moteur->depuisHtml(
            view('stock.bon-commande-pdf', ['bon' => $bon, 'societe' => $societe, 'logo' => $this->presentateur->logoDataUri()])->render(),
            'Bon de commande ' . $bon->reference(),
            (string) ($societe['raison_sociale'] ?: config('app.name'))
        );
    }

    public function nomFichier(BonCommande $bon): string
    {
        return preg_replace('/[^A-Za-z0-9_-]+/', '-', $bon->numero ?? ('brouillon-bc-' . $bon->id)) . '.pdf';
    }
}
