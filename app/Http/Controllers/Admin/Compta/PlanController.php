<?php

namespace App\Http\Controllers\Admin\Compta;

use App\Exceptions\Compta\ComptaException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Compta\CompteRequest;
use App\Models\Compta\Compte;
use App\Services\Compta\PlanService;
use Illuminate\Http\Request;

class PlanController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $classe = in_array((int) $request->query('classe'), range(1, 9), true) ? (int) $request->query('classe') : 1;

        $recherche = $q !== '' ? Compte::recherche($q)->orderBy('code')->paginate(50)->withQueryString() : null;
        $comptes = $recherche ?? Compte::where('classe', $classe)->orderBy('code')->get();

        return view('admin.pages.compta.plan', [
            'title' => 'Plan comptable SYSCOHADA',
            'classe' => $classe, 'q' => $q, 'comptes' => $comptes, 'recherche' => $recherche !== null,
            'compteurs' => Compte::selectRaw('classe, COUNT(*) AS n')->groupBy('classe')->pluck('n', 'classe'),
        ]);
    }

    public function store(CompteRequest $request, PlanService $plan)
    {
        try {
            $d = $request->validated();
            $compte = $plan->creerSousCompte($d['parent'], $d['code'], $d['libelle'], $request->user()->id);
        } catch (ComptaException $e) {
            return back()->withInput()->withErrors(['code' => $e->getMessage()]);
        }

        return redirect()->route('admin.compta.plan.index', ['q' => $compte->code])->with('success', 'Sous-compte ' . $compte->code . ' créé.');
    }

    public function activation(Request $request, Compte $compte, PlanService $plan)
    {
        $plan->basculer($compte, $request->user()->id);

        return back()->with('success', 'Compte ' . $compte->code . ($compte->actif ? ' activé.' : ' désactivé : il n’accepte plus de nouvelle écriture.'));
    }
}
