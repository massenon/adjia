<?php

namespace App\Http\Controllers\Admin\Compta;

use App\Exceptions\Compta\ComptaException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Compta\RapprochementRequest;
use App\Models\Compta\Compte;
use App\Models\Compta\Rapprochement;
use App\Services\Compta\BankReconciliationService;
use Illuminate\Http\Request;

class RapprochementController extends Controller
{
    public function index()
    {
        return view('admin.pages.compta.rapprochements.index', [
            'title' => 'Rapprochement bancaire',
            'rapprochements' => Rapprochement::with('compte:id,code,libelle')->orderByDesc('date_releve')->orderByDesc('id')->paginate(20),
            'comptes' => Compte::imputables()->where('classe', 5)->whereRaw('LENGTH(code) >= 3')->where(fn ($q) => $q->where('code', 'like', '52%')->orWhere('code', 'like', '55%')->orWhere('code', 'like', '56%')->orWhere('code', 'like', '51%'))->orderBy('code')->get(['id', 'code', 'libelle']),
        ]);
    }

    public function store(RapprochementRequest $request, BankReconciliationService $service)
    {
        try {
            $d = $request->validated();
            $r = $service->creer(Compte::findOrFail($d['compte_id']), $d['date_releve'], (int) $d['solde_releve'], $d['notes'] ?? null, $request->user()->id);
        } catch (ComptaException $e) {
            return back()->withInput()->withErrors(['compte_id' => $e->getMessage()]);
        }

        return redirect()->route('admin.compta.rapprochements.show', $r)->with('success', 'Rapprochement créé : importez le relevé puis pointez les lignes.');
    }

    public function show(Rapprochement $rapprochement, BankReconciliationService $service)
    {
        $rapprochement->load('compte:id,code,libelle');
        $situation = $service->situation($rapprochement);

        return view('admin.pages.compta.rapprochements.show', [
            'title' => 'Rapprochement ' . $rapprochement->compte->code . ' au ' . $rapprochement->date_releve->format('d/m/Y'),
            'r' => $rapprochement, 'situation' => $situation,
            'releves' => $rapprochement->releves()->with('ligne:id,debit,credit')->get(),
            'pointees' => \App\Models\Compta\Ligne::query()->join('compta_ecritures AS e', 'e.id', '=', 'compta_lignes.ecriture_id')->where('compta_lignes.rapprochement_id', $rapprochement->id)
                ->orderBy('e.date_ecriture')->select('compta_lignes.*', 'e.date_ecriture', 'e.numero', 'e.libelle AS ecriture_libelle')->get(),
        ]);
    }

    public function import(Request $request, Rapprochement $rapprochement, BankReconciliationService $service)
    {
        $request->validate(['releve' => ['required', 'file', 'mimes:csv,txt', 'max:2048']], ['releve.required' => 'Choisissez le fichier CSV du relevé.', 'releve.mimes' => 'Le relevé doit être un fichier CSV (modèle téléchargeable).']);
        try {
            $r = $service->importer($rapprochement, $request->file('releve')->getRealPath(), $request->user()->id);
        } catch (ComptaException $e) {
            return back()->with('error', $e->getMessage());
        }

        $retour = back()->with($r['importees'] > 0 ? 'success' : 'error', $r['importees'] . ' ligne(s) de relevé importée(s).');

        return $r['erreurs'] ? $retour->with('warning', implode(' ', array_slice($r['erreurs'], 0, 5))) : $retour;
    }

    public function modele(BankReconciliationService $service)
    {
        return response($service->modeleCsv(), 200, ['Content-Type' => 'text/csv; charset=UTF-8', 'Content-Disposition' => 'attachment; filename="modele-releve-bancaire.csv"']);
    }

    public function pointer(Request $request, Rapprochement $rapprochement, BankReconciliationService $service)
    {
        $ids = $request->validate(['lignes' => ['required', 'array', 'min:1'], 'lignes.*' => ['integer']], ['lignes.required' => 'Cochez au moins une ligne à pointer.'])['lignes'];
        try {
            $n = $service->pointer($rapprochement, $ids, $request->user()->id);
        } catch (ComptaException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', $n . ' ligne(s) pointée(s).');
    }

    public function depointer(Request $request, Rapprochement $rapprochement, BankReconciliationService $service)
    {
        $ids = $request->validate(['lignes' => ['required', 'array', 'min:1'], 'lignes.*' => ['integer']], ['lignes.required' => 'Cochez au moins une ligne à dépointer.'])['lignes'];
        try {
            $n = $service->depointer($rapprochement, $ids, $request->user()->id);
        } catch (ComptaException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', $n . ' ligne(s) dépointée(s).');
    }

    public function auto(Request $request, Rapprochement $rapprochement, BankReconciliationService $service)
    {
        try {
            $n = $service->proposerEtPointer($rapprochement, $request->user()->id);
        } catch (ComptaException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with($n > 0 ? 'success' : 'info', $n . ' ligne(s) de relevé rapprochée(s) automatiquement (même montant).');
    }

    public function valider(Request $request, Rapprochement $rapprochement, BankReconciliationService $service)
    {
        try {
            $service->valider($rapprochement, $request->user()->id);
        } catch (ComptaException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Rapprochement validé : écart nul.');
    }
}
