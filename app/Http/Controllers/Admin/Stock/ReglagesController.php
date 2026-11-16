<?php

namespace App\Http\Controllers\Admin\Stock;

use App\Http\Controllers\Controller;
use App\Http\Requests\Stock\ReglagesRequest;
use App\Models\Stock\Categorie;
use App\Models\Stock\Emplacement;
use App\Models\Stock\Unite;
use App\Services\Stock\StockSettings;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Réglages du module et référentiels (catégories, unités, emplacements). */
class ReglagesController extends Controller
{
    public function edit(StockSettings $reglages)
    {
        return view('admin.pages.stock.reglages', [
            'title' => 'Réglages du stock',
            'valeurs' => $reglages->tous(),
            'categories' => Categorie::withCount('articles')->orderBy('nom')->get(),
            'unites' => Unite::orderBy('libelle')->get(),
            'emplacements' => Emplacement::orderBy('nom')->get(),
        ]);
    }

    public function update(ReglagesRequest $request, StockSettings $reglages)
    {
        $reglages->enregistrer($request->valeurs());

        return redirect()->route('admin.stock.reglages.edit')->with('success', 'Réglages enregistrés.');
    }

    public function categorie(Request $request)
    {
        $v = $request->validate(['nom' => ['required', 'string', 'max:120', 'unique:stock_categories,nom']], ['nom.unique' => 'Cette catégorie existe déjà.', 'nom.required' => 'Saisissez le nom de la catégorie.']);
        Categorie::create($v);

        return back()->with('success', 'Catégorie ajoutée.');
    }

    public function supprimerCategorie(Categorie $categorie)
    {
        $categorie->delete();

        return back()->with('success', 'Catégorie supprimée : ses articles restent, sans catégorie.');
    }

    public function unite(Request $request)
    {
        $v = $request->validate([
            'code' => ['required', 'string', 'max:30', 'regex:/^[a-z0-9_]+$/', 'unique:stock_unites,code'],
            'libelle' => ['required', 'string', 'max:60'],
            'symbole' => ['required', 'string', 'max:15'],
        ], ['code.regex' => 'Le code ne contient que des minuscules, chiffres et _.', 'code.unique' => 'Ce code existe déjà.', 'required' => 'Ce champ est obligatoire.']);
        Unite::create($v);

        return back()->with('success', 'Unité ajoutée.');
    }

    public function emplacement(Request $request)
    {
        $v = $request->validate([
            'code' => ['required', 'string', 'max:30', 'regex:/^[a-z0-9_]+$/', 'unique:stock_emplacements,code'],
            'nom' => ['required', 'string', 'max:120'],
        ], ['code.regex' => 'Le code ne contient que des minuscules, chiffres et _.', 'code.unique' => 'Ce code existe déjà.', 'required' => 'Ce champ est obligatoire.']);
        Emplacement::create($v + ['actif' => true, 'par_defaut' => false]);

        return back()->with('success', 'Emplacement ajouté.');
    }

    /** Active ou désactive un emplacement, ou le définit comme emplacement par défaut (ventes, réceptions). */
    public function majEmplacement(Request $request, Emplacement $emplacement)
    {
        $action = $request->validate(['action' => ['required', Rule::in(['activer', 'desactiver', 'defaut'])]])['action'];
        if ($action === 'defaut') {
            Emplacement::where('par_defaut', true)->update(['par_defaut' => false]);
            $emplacement->update(['par_defaut' => true, 'actif' => true]);
        } elseif ($action === 'desactiver' && $emplacement->par_defaut) {
            return back()->with('error', 'Choisissez un autre emplacement par défaut avant de désactiver celui-ci.');
        } else {
            $emplacement->update(['actif' => $action === 'activer']);
        }

        return back()->with('success', 'Emplacement mis à jour.');
    }
}
