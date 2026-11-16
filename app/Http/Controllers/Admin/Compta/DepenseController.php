<?php

namespace App\Http\Controllers\Admin\Compta;

use App\Exceptions\Compta\ComptaException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Compta\DepenseRequest;
use App\Http\Requests\Compta\ReglementRequest;
use App\Models\Compta\Compte;
use App\Models\Compta\Depense;
use App\Models\Compta\Ecriture;
use App\Models\Stock\Fournisseur;
use App\Services\Compta\DepenseService;
use App\Support\Facturation\Money;
use Illuminate\Support\Facades\Storage;

class DepenseController extends Controller
{
    public function index(DepenseService $service)
    {
        $depenses = Depense::with(['compte:id,code,libelle', 'fournisseur:id,raison_sociale'])->orderByDesc('date_depense')->orderByDesc('id')->paginate(25);
        // État de l'écriture de chaque dépense (une requête pour toute la page).
        $ecritures = Ecriture::where('source_type', 'compta_depense')->where('source_event', 'depense')->whereIn('source_id', $depenses->pluck('id'))->get(['id', 'source_id', 'statut', 'numero', 'message'])->keyBy('source_id');

        return view('admin.pages.compta.depenses', [
            'title' => 'Dépenses et charges',
            'depenses' => $depenses, 'ecritures' => $ecritures, 'tauxDefaut' => $service->tauxParDefaut(),
            'fournisseurs' => Fournisseur::where('actif', true)->orderBy('raison_sociale')->get(['id', 'raison_sociale']),
            'modes' => Depense::MODES,
        ]);
    }

    public function store(DepenseRequest $request, DepenseService $service)
    {
        $d = $request->validated();
        $d['compte_id'] = Compte::where('code', $d['compte'])->value('id');
        try {
            $r = $service->enregistrer($d, $request->file('justificatif'), $request->user()->id);
        } catch (ComptaException $e) {
            return back()->withInput()->withErrors(['compte' => $e->getMessage()]);
        }

        $retour = redirect()->route('admin.compta.depenses.index');
        if ($r['ecriture']->estValidee()) {
            return $retour->with('success', 'Dépense de ' . Money::fcfa($r['depense']->montant_ttc) . ' enregistrée (écriture ' . $r['ecriture']->numero . ').');
        }

        return $retour->with('success', 'Dépense enregistrée.')->with('warning', 'L’écriture reste en brouillon : ' . $r['ecriture']->message);
    }

    public function reglement(ReglementRequest $request, DepenseService $service)
    {
        $d = $request->validated();
        try {
            $e = $service->reglerFournisseur((int) $d['fournisseur_id'], (int) $d['montant'], $d['date_reglement'], $d['mode'], $d['reference'] ?? null, $request->user()->id);
        } catch (ComptaException $ex) {
            return back()->withInput()->withErrors(['reglement' => $ex->getMessage()]);
        }

        return redirect()->route('admin.compta.depenses.index')->with('success', 'Règlement fournisseur enregistré (écriture ' . $e->numero . ').');
    }

    /** Justificatif servi depuis le stockage privé, derrière l'authentification et la permission. */
    public function justificatif(Depense $depense)
    {
        abort_unless($depense->justificatif !== null && Storage::exists($depense->justificatif), 404);

        return Storage::download($depense->justificatif, 'justificatif-depense-' . $depense->id . '.' . pathinfo($depense->justificatif, PATHINFO_EXTENSION));
    }
}
