<?php

namespace App\Http\Controllers\Admin\Crm;

use App\Http\Controllers\Controller;
use App\Services\Crm\CrmStatsService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request, CrmStatsService $stats)
    {
        $jours = in_array((int) $request->query('periode'), [7, 30, 90, 365], true) ? (int) $request->query('periode') : 30;

        return view('admin.pages.crm.dashboard', [
            'title' => 'Tableau de bord CRM',
            'stats' => $stats->tableauDeBord($jours),
        ]);
    }
}
