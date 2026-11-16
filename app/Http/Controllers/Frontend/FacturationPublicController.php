<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Http\Requests\Facturation\AcceptationRequest;
use App\Models\Facturation\Document;
use App\Services\Facturation\DocumentPresenter;
use App\Services\Facturation\DocumentService;
use App\Services\Facturation\Journal;
use App\Services\Facturation\LienClient;
use App\Services\Facturation\PdfRenderer;
use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * Page client d'un document, accessible par lien signé et à durée limitée (middleware « signed »).
 * Un brouillon n'est jamais exposé.
 */
class FacturationPublicController extends Controller
{
    private const EN_TETES = ['X-Robots-Tag' => 'noindex, nofollow', 'Cache-Control' => 'private, no-store', 'Referrer-Policy' => 'no-referrer'];

    public function show(Request $request, string $jeton, DocumentPresenter $presentateur, LienClient $liens, Journal $journal)
    {
        $document = $this->document($jeton);
        if ($document->consulte_le === null) {
            $document->forceFill(['consulte_le' => now()])->save();
            $journal->noter($document, 'consultation', null, null, 'Client');
        }
        $expiration = Carbon::createFromTimestamp((int) $request->query('expires'));

        return response()->view('facturation.public', $presentateur->donnees($document) + [
            'pdfUrl' => $liens->pdf($document, $expiration),
            'accepterUrl' => $document->peutEtreAccepte() ? $liens->accepter($document, $expiration) : null,
            'expireLe' => $expiration,
        ], 200, self::EN_TETES);
    }

    public function pdf(string $jeton, PdfRenderer $pdf)
    {
        $document = $this->document($jeton);

        return response($pdf->rendre($document), 200, self::EN_TETES + [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $pdf->nomFichier($document) . '"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function accepter(AcceptationRequest $request, string $jeton, DocumentService $documents, LienClient $liens)
    {
        $document = $this->document($jeton);
        $documents->changerStatutDevis($document, 'accepte', null, 'Client', trim($request->validated()['nom']));

        return redirect($liens->url($document, Carbon::createFromTimestamp((int) $request->query('expires'))))
            ->with('success', 'Merci ! Votre accord est enregistré. Nous revenons vers vous très vite.');
    }

    private function document(string $jeton): Document
    {
        return Document::where('jeton', $jeton)->where('statut', '!=', Document::BROUILLON)->firstOrFail();
    }
}
