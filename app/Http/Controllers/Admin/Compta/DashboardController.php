<?php

namespace App\Http\Controllers\Admin\Compta;

use App\Http\Controllers\Controller;
use App\Services\Compta\ComptaStats;

class DashboardController extends Controller
{
    public function index(ComptaStats $stats)
    {
        return view('admin.pages.compta.dashboard', ['title' => 'Tableau de bord Comptabilité', 'd' => $stats->tableauDeBord()]);
    }
}
