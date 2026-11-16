<?php

namespace App\Http\Controllers\Admin\Stock;

use App\Http\Controllers\Controller;
use App\Models\Stock\Niveau;
use App\Services\Stock\StockStats;

class DashboardController extends Controller
{
    public function index(StockStats $stats)
    {
        return view('admin.pages.stock.dashboard', [
            'title' => 'Tableau de bord Stock',
            'kpis' => $stats->tableauDeBord(),
            'niveauxBas' => Niveau::with(['article:id,nom,reference,unite_stock_id', 'article.uniteStock:id,symbole', 'emplacement:id,nom'])
                ->whereNotNull('seuil_minimum')->whereColumn('quantite', '<', 'seuil_minimum')->orderBy('quantite')->limit(10)->get(),
        ]);
    }
}
