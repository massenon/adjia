<?php

namespace App\Http\Controllers\Admin\Compta;

use App\Exceptions\Compta\ComptaException;
use App\Http\Controllers\Controller;
use App\Models\Compta\Compte;
use App\Models\Compta\Lettrage;
use App\Services\Compta\LetteringService;
use Illuminate\Http\Request;

class LettrageController extends Controller
{
    public function index(Request $request, LetteringService $lettrage)
    {
        $comptes = Compte::where('lettrable', true)->where('imputable', true)->whereIn('type', [Compte::CLIENT, Compte::FOURNISSEUR])->orderBy('code')->get(['id', 'code', 'libelle', 'type']);
        $compte = $comptes->firstWhere('id', (int) $request->query('compte_id')) ?? $comptes->firstWhere('code', '4111') ?? $comptes->first();
        $tiers = $request->query('tiers');
        $lignes = $compte ? $lettrage->lignesOuvertes($compte, is_string($tiers) && $tiers !== '' ? $tiers : null) : collect();

        return view('admin.pages.compta.lettrage', [
            'title' => 'Lettrage des comptes de tiers',
            'comptes' => $comptes, 'compte' => $compte, 'tiers' => $tiers,
            'groupes' => $lignes->groupBy('tiers_cle'),
            'propositions' => $compte && $request->boolean('proposer') ? $lettrage->propositions($compte, is_string($tiers) && $tiers !== '' ? $tiers : null) : null,
            'recents' => $compte ? Lettrage::where('compte_id', $compte->id)->withCount('lignes')->orderByDesc('id')->limit(15)->get() : collect(),
        ]);
    }

    public function store(Request $request, LetteringService $lettrage)
    {
        $ids = $request->validate(['lignes' => ['required', 'array', 'min:2'], 'lignes.*' => ['integer']], ['lignes.required' => 'Cochez au moins deux lignes à lettrer.', 'lignes.min' => 'Cochez au moins deux lignes à lettrer.'])['lignes'];
        try {
            $l = $lettrage->lettrer($ids, $request->user()->id);
        } catch (ComptaException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Lignes lettrées (lettre ' . $l->lettre . ').');
    }

    public function destroy(Request $request, Lettrage $lettrage, LetteringService $service)
    {
        $service->delettrer($lettrage, $request->user()->id);

        return back()->with('success', 'Lettrage ' . $lettrage->lettre . ' annulé.');
    }
}
