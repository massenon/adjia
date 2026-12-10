<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Bloque le panier, l'achat immédiat et le paiement en ligne quand ils sont désactivés dans l'administration
 * (réglage « cart_enabled »). Les requêtes AJAX reçoivent un 403 JSON, les pages sont redirigées vers le contact.
 */
class CartEnabled
{
    public function handle(Request $request, Closure $next)
    {
        if (cartEnabled()) {
            return $next($request);
        }

        $message = __('La commande en ligne est momentanément indisponible. Commandez par WhatsApp ou demandez un devis.');
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['status' => false, 'message' => $message], 403);
        }

        return redirect()->route('contact.us')->with('error', $message);
    }
}
