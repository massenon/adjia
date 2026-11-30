<?php

namespace App\Http\Controllers\Admin\Facturation;

use App\Http\Controllers\Controller;
use App\Services\Facturation\FacturationStats;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    private const PERIODES = ['30' => '30 derniers jours', '90' => '90 derniers jours', 'annee' => 'Année en cours', '365' => '12 derniers mois'];

    public function index(Request $request, FacturationStats $stats)
    {
        $periode = array_key_exists((string) $request->query('periode'), self::PERIODES) ? (string) $request->query('periode') : '30';
        $fin = now()->endOfDay();
        $debut = $periode === 'annee' ? now()->startOfYear() : now()->subDays((int) $periode - 1)->startOfDay();

        return view('admin.pages.facturation.dashboard', [
            'title' => 'Facturation pro forma',
            'periode' => $periode,
            'periodes' => self::PERIODES,
            'kpis' => $stats->tableauDeBord($debut, $fin),
            'debut' => $debut,
            'fin' => $fin,
        ]);
    }
}
