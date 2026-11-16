<?php

namespace App\Http\Controllers\Admin\Stock;

use App\Http\Controllers\Controller;
use App\Http\Requests\Stock\ImportArticlesRequest;
use App\Services\Stock\ArticleCsv;

class ArticleImportController extends Controller
{
    public function create()
    {
        return view('admin.pages.stock.articles.import', ['title' => 'Importer des articles', 'rapport' => session('rapport'), 'max' => ArticleCsv::MAX_LIGNES]);
    }

    public function modele(ArticleCsv $csv)
    {
        return $csv->modele();
    }

    public function store(ImportArticlesRequest $request, ArticleCsv $csv)
    {
        $rapport = $csv->importer($request->file('fichier')->getRealPath());

        return redirect()->route('admin.stock.articles.import')->with('rapport', $rapport)
            ->with($rapport['erreurs'] === [] ? 'success' : 'warning', $rapport['crees'] . ' article(s) créé(s), ' . $rapport['mis_a_jour'] . ' mis à jour, ' . count($rapport['erreurs']) . ' ligne(s) en erreur.');
    }
}
