<?php

namespace App\Http\Controllers\Admin\Stock;

use App\Http\Controllers\Controller;
use App\Http\Requests\Stock\InventaireRequest;
use App\Http\Requests\Stock\InventaireSaisieRequest;
use App\Models\Stock\Emplacement;
use App\Models\Stock\Inventaire;
use App\Services\Stock\InventoryService;

class InventaireController extends Controller
{
    public function index()
    {
        return view('admin.pages.stock.inventaires.index', [
            'title' => 'Inventaires',
            'inventaires' => Inventaire::with('emplacement:id,nom')->withCount(['lignes', 'lignes as comptees_count' => fn ($q) => $q->whereNotNull('quantite_comptee')])->latest('id')->paginate(20),
            'emplacements' => Emplacement::where('actif', true)->orderBy('nom')->get(['id', 'nom']),
        ]);
    }

    public function store(InventaireRequest $request, InventoryService $service)
    {
        $inventaire = $service->ouvrir((int) $request->input('emplacement_id'), $request->input('date_inventaire'), $request->input('notes'), $request->user()->id);

        return redirect()->route('admin.stock.inventaires.show', $inventaire)->with('success', 'Inventaire ouvert : saisissez les quantités comptées.');
    }

    public function show(Inventaire $inventaire)
    {
        $inventaire->load(['emplacement', 'lignes.article.uniteStock']);

        return view('admin.pages.stock.inventaires.show', ['title' => 'Inventaire ' . $inventaire->reference(), 'inventaire' => $inventaire]);
    }

    public function saisir(InventaireSaisieRequest $request, Inventaire $inventaire, InventoryService $service)
    {
        $this->authorize('update', $inventaire);
        $service->saisir($inventaire, $request->input('lignes'));

        return redirect()->route('admin.stock.inventaires.show', $inventaire)->with('success', 'Comptages enregistrés.');
    }

    public function valider(Inventaire $inventaire, InventoryService $service)
    {
        $this->authorize('update', $inventaire);
        $ajustements = $service->valider($inventaire, auth()->id());

        return redirect()->route('admin.stock.inventaires.show', $inventaire)->with('success', 'Inventaire validé : ' . $ajustements . ' ajustement(s) enregistré(s) dans le journal.');
    }

    public function annuler(Inventaire $inventaire, InventoryService $service)
    {
        $this->authorize('update', $inventaire);
        $service->annuler($inventaire);

        return redirect()->route('admin.stock.inventaires.index')->with('success', 'Inventaire annulé : aucun mouvement n’a été créé.');
    }
}
