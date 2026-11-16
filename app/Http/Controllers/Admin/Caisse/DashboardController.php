<?php

namespace App\Http\Controllers\Admin\Caisse;

use App\Http\Controllers\Controller;
use App\Models\Caisse\PointVente;
use App\Services\Caisse\CashReportService;
use Carbon\Carbon;
use Illuminate\Http\Request;

/** Tableau de bord de la caisse : indicateurs réels de la période (par défaut, aujourd'hui), sans estimation. */
class DashboardController extends Controller
{
    public function index(Request $request, CashReportService $rapports)
    {
        $periode = in_array($request->input('periode'), ['jour', '7', '30'], true) ? $request->input('periode') : 'jour';
        $au = Carbon::now()->endOfDay();
        $du = match ($periode) {
            '7' => Carbon::now()->subDays(6)->startOfDay(),
            '30' => Carbon::now()->subDays(29)->startOfDay(),
            default => Carbon::now()->startOfDay(),
        };
        $pointVenteId = (int) $request->input('point_vente_id') ?: null;

        return view('admin.pages.caisse.dashboard', [
            'title' => 'Caisse',
            'periode' => $periode,
            'pointVenteId' => $pointVenteId,
            'pointsVente' => PointVente::orderBy('nom')->get(['id', 'nom']),
            'kpis' => $rapports->tableauDeBord($du, $au, $pointVenteId),
        ]);
    }
}
