<?php

namespace App\Http\Controllers\Admin\Facturation;

use App\Http\Controllers\Controller;
use App\Http\Requests\Facturation\PaiementRequest;
use App\Models\Facturation\Document;
use App\Models\Facturation\Paiement;
use App\Services\Facturation\PaymentService;
use App\Support\Facturation\Money;
use Illuminate\Http\Request;

class PaiementController extends Controller
{
    public function store(PaiementRequest $request, Document $document, PaymentService $paiements)
    {
        $this->authorize('pay', $document);
        $paiement = $paiements->enregistrer($document, $request->validated(), $request->user()->id);

        return redirect()->route('admin.facturation.documents.show', $document)
            ->with('success', 'Paiement de ' . Money::fcfa($paiement->montant) . ' enregistré.');
    }

    public function destroy(Request $request, Document $document, Paiement $paiement, PaymentService $paiements)
    {
        abort_unless($paiement->document_id === $document->id, 404);
        $this->authorize('deletePayment', $document);
        $paiements->supprimer($paiement, $request->user()->id);

        return redirect()->route('admin.facturation.documents.show', $document)->with('success', 'Paiement supprimé.');
    }
}
