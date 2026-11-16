<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\ClickEvent;
use Illuminate\Http\Request;

/**
 * Enregistre un clic sur un bouton de contact ou d'action (WhatsApp, appel, e-mail, CTA).
 * Données minimales : aucune IP ni donnée personnelle, empreinte anonyme salée et quotidienne.
 */
class ClickTrackingController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'type' => 'required|in:' . implode(',', ClickEvent::TYPES),
            'label' => 'nullable|string|max:150',
            'target' => 'nullable|string|max:500',
            'page' => 'nullable|string|max:255',
            'product_id' => 'nullable|integer|min:1',
        ]);

        $ua = (string) $request->userAgent();

        // Les robots n'entrent pas dans les statistiques.
        if (preg_match('/bot|crawl|spider|slurp|headless/i', $ua)) {
            return response()->noContent();
        }

        $device = preg_match('/ipad|tablet/i', $ua) ? 'tablet' : (preg_match('/mobile|android|iphone/i', $ua) ? 'mobile' : 'desktop');

        ClickEvent::create($data + [
            'visitor' => hash('sha256', config('app.key') . date('Y-m-d') . $request->ip() . $ua),
            'device' => $device,
            'created_at' => now(),
        ]);

        return response()->noContent();
    }
}
