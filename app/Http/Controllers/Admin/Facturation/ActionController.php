<?php

namespace App\Http\Controllers\Admin\Facturation;

use App\Http\Controllers\Controller;
use App\Http\Requests\Facturation\AvoirRequest;
use App\Models\Facturation\Document;
use App\Services\Facturation\Diffusion;
use App\Services\Facturation\DocumentService;
use App\Services\Facturation\InvoiceFactory;
use Illuminate\Http\Request;

/** Actions sur un document existant : émettre, dupliquer, décider d'un devis, convertir, créditer, envoyer, relancer. */
class ActionController extends Controller
{
    public function emettre(Request $request, Document $document, DocumentService $documents)
    {
        $this->authorize('issue', $document);
        $document = $documents->emettre($document, $request->user()->id);

        return redirect()->route('admin.facturation.documents.show', $document)
            ->with('success', $document->libelleType() . ' ' . $document->numero . ' émis' . ($document->estFacture() || $document->estAvoir() ? ' : il n’est plus modifiable.' : '.'));
    }

    public function dupliquer(Request $request, Document $document, DocumentService $documents)
    {
        $this->authorize('view', $document);
        $this->authorize('create', Document::class);
        $copie = $documents->dupliquer($document, $request->user()->id);

        return redirect()->route('admin.facturation.documents.edit', $copie)->with('success', 'Copie créée en brouillon.');
    }

    public function decision(Request $request, Document $document, string $decision, DocumentService $documents)
    {
        $this->authorize('decide', $document);
        $documents->changerStatutDevis($document, $decision, $request->user()->id);

        return redirect()->route('admin.facturation.documents.show', $document)
            ->with('success', ['accepte' => 'Devis marqué comme accepté.', 'refuse' => 'Devis marqué comme refusé.', 'expire' => 'Devis marqué comme expiré.'][$decision]);
    }

    /** Devis accepté → brouillon de facture pro forma (copie figée), à vérifier puis émettre. */
    public function convertir(Request $request, Document $document, InvoiceFactory $factory)
    {
        $this->authorize('convert', $document);
        $facture = $factory->factureDepuisDevis($document, $request->user()->id);

        return redirect()->route('admin.facturation.documents.show', $facture)->with('success', 'Brouillon de facture pro forma créé depuis le devis ' . $document->numero . '.');
    }

    public function avoir(AvoirRequest $request, Document $document, InvoiceFactory $factory)
    {
        $this->authorize('credit', $document);
        $quantites = $request->input('type') === 'partiel' ? ($request->validated()['quantites'] ?? []) : null;
        $avoir = $factory->avoirDepuisFacture($document, $quantites, $request->validated()['motif'], $request->user()->id);

        return redirect()->route('admin.facturation.documents.show', $avoir)->with('success', 'Brouillon d’avoir créé : vérifiez-le puis émettez-le.');
    }

    public function envoyer(Request $request, Document $document, Diffusion $diffusion)
    {
        $this->authorize('send', $document);
        $diffusion->envoyerParEmail($document, $request->user()->id);

        return back()->with('success', 'E-mail envoyé à ' . $document->client_email . ' avec le PDF en pièce jointe.');
    }

    public function relancer(Request $request, Document $document, string $canal, Diffusion $diffusion)
    {
        $this->authorize('send', $document);
        $resultat = $diffusion->relancer($document, $canal, $request->user()->id);

        return back()->with('success', $resultat['email'] ? 'Rappel envoyé par e-mail.' : 'Relance ajoutée au CRM (menu CRM, Relances).');
    }
}
