<?php

namespace App\Http\Controllers\Admin\Caisse;

use App\Http\Controllers\Controller;
use App\Http\Requests\Caisse\RetourRequest;
use App\Models\Caisse\PointVente;
use App\Models\Caisse\Vente;
use App\Services\Caisse\Audit;
use App\Services\Caisse\CaisseCsvExporter;
use App\Services\Caisse\CaisseSettings;
use App\Services\Caisse\ReceiptRenderer;
use App\Services\Caisse\ReturnService;
use App\Support\Facturation\Money;
use Illuminate\Http\Request;

/** Historique des ventes : détail, réimpression du ticket (DUPLICATA), reçu PDF, facture PDF, WhatsApp, e-mail, retour par avoir. */
class VenteController extends Controller
{
    private const PAR_PAGE = 25;

    public function index(Request $request, CaisseSettings $reglages)
    {
        $filtres = $this->filtres($request);
        $base = Vente::filtrer($filtres);
        $totaux = (clone $base)->reorder()->selectRaw('COUNT(*) AS n, COALESCE(SUM(total_ttc), 0) AS ttc')->first();

        return view('admin.pages.caisse.ventes.index', [
            'title' => 'Historique des ventes',
            'filtres' => $filtres,
            'ventes' => $base->with(['pointVente:id,nom', 'caissier:id,name', 'document:id,numero,statut,montant_avoirs', 'paiements'])->paginate(self::PAR_PAGE)->withQueryString(),
            'totaux' => ['n' => (int) $totaux->n, 'ttc' => (int) $totaux->ttc],
            'pointsVente' => PointVente::orderBy('nom')->get(['id', 'nom']),
            'modes' => $reglages->modes(),
        ]);
    }

    public function show(Vente $vente, CaisseSettings $reglages)
    {
        $this->authorize('view', $vente);
        $vente->load(['pointVente', 'caissier:id,name', 'session:id,numero_z,statut', 'document.paiements', 'lignes', 'paiements', 'retours.avoir:id,numero,total_ttc', 'retours.auteur:id,name']);

        return view('admin.pages.caisse.ventes.show', [
            'title' => 'Vente ' . $vente->reference(),
            'vente' => $vente,
            'modes' => $reglages->modes(),
            'peutRetourner' => auth()->user()->can('retourner', $vente),
        ]);
    }

    /** Ticket imprimable ; « ?duplicata=1 » ajoute la mention DUPLICATA (réimpression). */
    public function ticket(Request $request, Vente $vente, ReceiptRenderer $recus, Audit $audit)
    {
        $this->authorize('view', $vente);
        $duplicata = $request->boolean('duplicata');
        if ($duplicata) {
            $audit->noter('reimpression', 'vente', $vente->id, $vente->reference(), $request->user()->id);
        }

        return response($recus->ticketHtml($vente, $duplicata))->header('Cache-Control', 'no-store');
    }

    public function recu(Request $request, Vente $vente, ReceiptRenderer $recus)
    {
        $this->authorize('view', $vente);

        return response($recus->recuPdf($vente, (string) $request->input('papier', 'A5')), 200, [
            'Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline; filename="recu-' . $vente->reference() . '.pdf"',
        ]);
    }

    public function facture(Vente $vente, ReceiptRenderer $recus)
    {
        $this->authorize('view', $vente);

        return response($recus->facturePdf($vente), 200, [
            'Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline; filename="' . $vente->document->numero . '.pdf"',
        ]);
    }

    /** Redirige vers wa.me avec le message pré-rempli (résumé et lien signé vers la facture pro forma). */
    public function whatsapp(Request $request, Vente $vente, ReceiptRenderer $recus)
    {
        $this->authorize('view', $vente);
        $v = $request->validate(['telephone' => ['nullable', 'string', 'max:30']], ['max' => 'Numéro trop long.']);

        return redirect()->away($recus->lienWhatsapp($vente->load('document'), $v['telephone'] ?? null));
    }

    public function email(Request $request, Vente $vente, ReceiptRenderer $recus)
    {
        $this->authorize('view', $vente);
        $v = $request->validate(['email' => ['required', 'email', 'max:191']], ['required' => 'Saisissez l’adresse e-mail.', 'email' => 'Adresse e-mail invalide.']);
        $recus->envoyerEmail($vente, $v['email']);

        return back()->with('success', 'Reçu envoyé à ' . $v['email'] . '.');
    }

    public function retour(RetourRequest $request, Vente $vente, ReturnService $retours)
    {
        $vente->load('document');
        $this->authorize('retourner', $vente);
        $retour = $retours->retourner($vente, $request->quantites(), (string) $request->input('motif'), (string) $request->input('mode'), $request->user());

        return redirect()->route('admin.caisse.ventes.show', $vente)->with('success', 'Retour enregistré : avoir de ' . Money::fcfa($retour->montant) . '.');
    }

    public function export(Request $request, CaisseCsvExporter $export)
    {
        return $export->ventes(Vente::filtrer($this->filtres($request)), 'ventes-caisse-' . now()->format('Y-m-d') . '.csv');
    }

    private function filtres(Request $request): array
    {
        return $request->only(['q', 'du', 'au', 'point_vente_id', 'mode', 'etat']);
    }
}
