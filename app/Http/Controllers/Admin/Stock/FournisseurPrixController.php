<?php

namespace App\Http\Controllers\Admin\Stock;

use App\Http\Controllers\Controller;
use App\Http\Requests\Stock\FournisseurPrixRequest;
use App\Models\Stock\Article;
use App\Models\Stock\Fournisseur;
use App\Models\Stock\FournisseurArticle;
use App\Services\Stock\SupplierPriceService;

/** Prix d'achat par fournisseur : ajout ou mise à jour (l'historique des prix est conservé), retrait. */
class FournisseurPrixController extends Controller
{
    public function store(FournisseurPrixRequest $request, SupplierPriceService $prix)
    {
        $prix->definir(Article::findOrFail($request->input('article_id')), Fournisseur::findOrFail($request->input('fournisseur_id')), $request->donnees(), $request->user()->id);

        return back()->with('success', 'Prix d’achat enregistré (l’ancien prix reste dans l’historique).');
    }

    /** Retire le prix sans effacer son historique : il n'est plus proposé pour les commandes. */
    public function destroy(FournisseurArticle $prix)
    {
        $prix->update(['actif' => false, 'prefere' => false]);

        return back()->with('success', 'Prix retiré : il n’est plus proposé pour les commandes. L’historique est conservé.');
    }
}
