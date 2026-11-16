<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClickEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ClickStatsController extends Controller
{
    public function index(Request $request)
    {
        $days = in_array((int) $request->query('periode'), [7, 30, 90, 365], true) ? (int) $request->query('periode') : 30;
        $type = in_array($request->query('type'), ClickEvent::TYPES, true) ? $request->query('type') : null;
        $since = now()->subDays($days - 1)->startOfDay();

        $base = fn () => ClickEvent::where('created_at', '>=', $since)->when($type, fn ($q) => $q->where('type', $type));

        $byType = ClickEvent::where('created_at', '>=', $since)
            ->select('type', DB::raw('COUNT(*) as total'))->groupBy('type')->pluck('total', 'type');

        $daily = $base()->select(DB::raw('DATE(created_at) as day'), DB::raw('COUNT(*) as total'))
            ->groupBy('day')->orderBy('day')->pluck('total', 'day');
        $series = [];
        for ($d = $since->copy(); $d->lte(now()); $d->addDay()) {
            $series[$d->format('Y-m-d')] = (int) ($daily[$d->format('Y-m-d')] ?? 0);
        }

        return view('admin.pages.click_stats.index', [
            'title' => 'Statistiques de clics',
            'days' => $days,
            'type' => $type,
            'types' => ClickEvent::TYPES,
            'total' => $base()->count(),
            'visitors' => $base()->distinct()->count('visitor'),
            'byType' => $byType,
            'series' => $series,
            'topLabels' => $base()->select('type', 'label', DB::raw('COUNT(*) as total'))
                ->groupBy('type', 'label')->orderByDesc('total')->limit(10)->get(),
            'topPages' => $base()->select('page', DB::raw('COUNT(*) as total'))
                ->whereNotNull('page')->groupBy('page')->orderByDesc('total')->limit(10)->get(),
            'devices' => $base()->select('device', DB::raw('COUNT(*) as total'))->groupBy('device')->pluck('total', 'device'),
            'recent' => $base()->latest('created_at')->limit(15)->get(),
        ]);
    }
}
