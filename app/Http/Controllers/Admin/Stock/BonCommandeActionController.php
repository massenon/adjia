<?php

namespace App\Http\Controllers\Admin\Stock;

use App\Http\Controllers\Controller;
use App\Http\Requests\Stock\ReceptionRequest;
use App\Mail\PurchaseOrderMail;
use App\Models\Stock\BonCommande;
use App\Services\Emails\SafeMailer;
use App\Services\Stock\PurchaseOrderPdf;
use App\Services\Stock\PurchaseOrderService;
use Illuminate\Http\Request;

/** Actions sur un bon de commande : émission, annulation, réception, PDF, envoi au fournisseur. */
class BonCommandeActionController extends Controller
{
    public function emettre(BonCommande $bon, PurchaseOrderService $service)
    {
        $this->authorize('issue', $bon);
        $bon = $service->emettre($bon);

        return redirect()->route('admin.stock.bons.show', $bon)->with('success', 'Bon de commande émis sous le numéro ' . $bon->numero . '. Envoyez-le maintenant au fournisseur.');
    }

    public function annuler(BonCommande $bon, PurchaseOrderService $service)
    {
        $this->authorize('cancel', $bon);
        $service->annuler($bon);

        return redirect()->route('admin.stock.bons.show', $bon)->with('success', 'Bon de commande annulé.');
    }

    public function recevoir(ReceptionRequest $request, BonCommande $bon, PurchaseOrderService $service)
    {
        $this->authorize('receive', $bon);
        $mouvements = $service->recevoir($bon, $request->input('quantites'), (int) $request->input('emplacement_id'), $request->user()->id, $request->input('jeton'));

        return redirect()->route('admin.stock.bons.show', $bon)->with('success', $mouvements === []
            ? 'Cette réception avait déjà été enregistrée.'
            : count($mouvements) . ' ligne(s) reçue(s) : le stock, le coût moyen et le dernier prix d’achat sont à jour.');
    }

    /** PDF affiché dans le navigateur, ou téléchargé avec ?telecharger=1. */
    public function pdf(Request $request, BonCommande $bon, PurchaseOrderPdf $pdf)
    {
        return response($pdf->rendre($bon), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => ($request->boolean('telecharger') ? 'attachment' : 'inline') . '; filename="' . $pdf->nomFichier($bon) . '"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function envoyer(BonCommande $bon, SafeMailer $mailer)
    {
        $this->authorize('send', $bon);
        $bon->load('fournisseur', 'lignes');
        if (! $mailer->send($bon->fournisseur->email, new PurchaseOrderMail($bon))) {
            return back()->with('error', 'Envoi impossible : vérifiez l’adresse e-mail du fournisseur.');
        }

        return back()->with('success', 'Bon de commande envoyé à ' . $bon->fournisseur->email . ' (PDF joint).');
    }
}
