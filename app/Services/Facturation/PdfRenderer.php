<?php

namespace App\Services\Facturation;

use App\Models\Facturation\Document;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Facades\File;

/**
 * Rendu PDF (dompdf) d'un devis, d'une facture ou d'un avoir. Police DejaVu Sans, fournie avec dompdf (DM Sans n'est
 * disponible qu'en WOFF2, format que dompdf ne sait pas embarquer) ; texte réel, aucune ressource distante.
 */
class PdfRenderer
{
    public function __construct(private DocumentPresenter $presentateur)
    {
    }

    public function rendre(Document $document): string
    {
        $html = view('facturation.pdf', $this->presentateur->donnees($document))->render();

        $dossier = storage_path('app/dompdf');
        File::ensureDirectoryExists($dossier);
        $options = new Options();
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isRemoteEnabled', false);
        $options->set('isPhpEnabled', false);
        $options->set('isHtml5ParserEnabled', true);
        $options->set('fontDir', $dossier);
        $options->set('fontCache', $dossier);
        $options->set('tempDir', $dossier);
        $options->set('chroot', [base_path()]);
        $options->set('pdfBackend', 'CPDF');

        $dompdf = new Dompdf($options);
        $dompdf->setPaper('A4');
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->render();
        $dompdf->addInfo('Title', $document->libelleType() . ' ' . $document->reference());
        $dompdf->addInfo('Author', (string) ($document->societe['raison_sociale'] ?? config('app.name')));

        return $dompdf->output();
    }

    public function nomFichier(Document $document): string
    {
        return preg_replace('/[^A-Za-z0-9_-]+/', '-', $document->numero ?? ('brouillon-' . $document->type . '-' . $document->id)) . '.pdf';
    }
}
