<?php

namespace App\Http\Controllers\Admin\Compta;

use App\Exceptions\Compta\ComptaException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Compta\ExerciceRequest;
use App\Models\Compta\Ecriture;
use App\Models\Compta\Exercice;
use App\Models\Compta\Periode;
use App\Services\Compta\ClotureService;
use App\Services\Compta\ExerciceService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ExerciceController extends Controller
{
    public function index(Request $request, ClotureService $cloture, ExerciceService $exercices)
    {
        $liste = Exercice::orderByDesc('date_debut')->get();
        $courant = $liste->firstWhere('id', (int) $request->query('exercice')) ?? $liste->firstWhere('statut', Exercice::OUVERT) ?? $liste->first();
        $dernier = $liste->first();

        return view('admin.pages.compta.exercices', [
            'title' => 'Exercices et périodes',
            'exercices' => $liste, 'courant' => $courant,
            'periodes' => $courant ? $courant->periodes()->get() : collect(),
            'ecrituresParPeriode' => $courant ? Ecriture::where('exercice_id', $courant->id)->groupBy('periode_id')->selectRaw('periode_id, COUNT(*) AS n')->pluck('n', 'periode_id') : collect(),
            'controles' => $courant && $courant->estOuvert() ? $cloture->controles($courant) : [],
            'peutCloturer' => $courant && $courant->estOuvert() ? $cloture->peutCloturer($courant) : false,
            // Proposition pour l'exercice suivant : le lendemain du dernier exercice, sur douze mois.
            'proposition' => $dernier ? ['debut' => $dernier->date_fin->copy()->addDay(), 'fin' => $dernier->date_fin->copy()->addDay()->addYear()->subDay()] : ['debut' => today()->startOfYear(), 'fin' => today()->endOfYear()->startOfDay()],
            'ouvert' => $exercices->ouvert(),
        ]);
    }

    public function store(ExerciceRequest $request, ClotureService $cloture)
    {
        try {
            $d = $request->validated();
            $e = $cloture->ouvrir(Carbon::parse($d['date_debut']), Carbon::parse($d['date_fin']), $d['libelle'] ?? null, $request->user()->id);
        } catch (ComptaException $ex) {
            return back()->withInput()->withErrors(['date_debut' => $ex->getMessage()]);
        }

        return redirect()->route('admin.compta.exercices.index', ['exercice' => $e->id])->with('success', 'Exercice « ' . $e->libelle . ' » ouvert' . ($e->a_nouveaux_generes ? ', à-nouveaux générés.' : '.'));
    }

    public function cloturer(Request $request, Exercice $exercice, ClotureService $cloture)
    {
        try {
            $cloture->cloturer($exercice, $request->user()->id);
        } catch (ComptaException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.compta.exercices.index', ['exercice' => $exercice->id])->with('success', 'Exercice « ' . $exercice->libelle . ' » clôturé. Ouvrez l’exercice suivant pour reporter les à-nouveaux.');
    }

    public function verrou(Request $request, Periode $periode, ExerciceService $exercices)
    {
        try {
            $periode->verrouillee ? $exercices->deverrouiller($periode, $request->user()->id) : $exercices->verrouiller($periode, $request->user()->id);
        } catch (ComptaException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Période de ' . $periode->libelle . ($periode->fresh()->verrouillee ? ' verrouillée.' : ' déverrouillée.'));
    }
}
