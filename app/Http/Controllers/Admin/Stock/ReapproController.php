<?php

namespace App\Http\Controllers\Admin\Stock;

use App\Http\Controllers\Controller;
use App\Services\Stock\PurchaseOrderService;
use App\Services\Stock\ReorderPlanner;
use App\Support\Stock\Qty;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ReapproController extends Controller
{
    public function index(ReorderPlanner $planificateur)
    {
        $propositions = $planificateur->propositions();
        $commandables = $propositions->filter(fn ($p) => $p['fournisseur'] !== null && Qty::estPositif($p['quantite_achat']));

        return view('admin.pages.stock.reappro.index', [
            'title' => 'À réapprovisionner',
            'groupes' => $commandables->groupBy(fn ($p) => $p['fournisseur']->id)->map(fn ($lignes) => ['fournisseur' => $lignes->first()['fournisseur'], 'lignes' => $lignes]),
            'autres' => $propositions->reject(fn ($p) => $commandables->contains($p)),
        ]);
    }

    /** Un brouillon par fournisseur, pré-rempli avec les quantités suggérées et les prix connus. */
    public function store(Request $request, PurchaseOrderService $service)
    {
        $ids = array_map('intval', (array) $request->input('articles', []));
        if ($ids === []) {
            throw ValidationException::withMessages(['articles' => 'Cochez au moins un article à commander.']);
        }
        $bons = $service->creerDepuisPropositions($ids, $request->user()->id);
        if ($bons->isEmpty()) {
            return back()->with('error', 'Aucun article sélectionné n’est commandable : il faut un fournisseur avec un prix valide.');
        }

        return redirect()->route('admin.stock.bons.index', ['statut' => 'brouillon'])
            ->with('success', $bons->count() . ' brouillon(s) de bon de commande créé(s) : un par fournisseur. Vérifiez-les puis émettez-les.');
    }
}
