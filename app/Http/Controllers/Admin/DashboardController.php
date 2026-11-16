<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Stock\StockAlertService;
use App\Support\Admin\DashboardStats;
use App\Support\Admin\SeoAudit;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function Dashboard(Request $request)
    {
        $days = in_array((int) $request->query('periode'), [7, 30, 90], true) ? (int) $request->query('periode') : 30;
        $stats = new DashboardStats($days);
        $seo = new SeoAudit();

        return view('admin.pages.dashboard', [
            'title' => __('Dashboard'),
            'days' => $days,
            'kpis' => $stats->kpis(),
            'charts' => [
                'ventes' => $stats->ventesParJour(),
                'statuts' => $stats->commandesParStatut(),
                'clics' => $stats->clics(),
            ],
            'stockAlertes' => $request->user()?->can('stock-dashboard') ? app(StockAlertService::class)->compteurs() : null,
            'dernieresCommandes' => $stats->dernieresCommandes(),
            'statutLabels' => DashboardStats::STATUT_LABELS,
            'seoCouverture' => $seo->couverture(),
            'seoPages' => $seo->pagesLesPlusCliquees($days),
            'seoIndexation' => $seo->indexation(),
        ]);
    }
}
