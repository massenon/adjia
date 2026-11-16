<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\AbandonedCart;
use App\Services\Emails\AbandonedCartService;
use Gloudemans\Shoppingcart\Facades\Cart;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AbandonedCartController extends Controller
{
    public function __construct(private AbandonedCartService $carts)
    {
    }

    /**
     * Mémorise le panier de la session pour un client qui accepte d'être relancé (case à cocher de /commande).
     */
    public function capture(Request $request)
    {
        $data = $request->validate([
            'reminder_consent' => ['accepted'],
            'billing_name' => ['nullable', 'string', 'max:120'],
            'billing_email' => ['nullable', 'email', 'max:191'],
            'billing_phone' => ['nullable', 'string', 'max:30'],
        ], [
            'reminder_consent.accepted' => 'Le consentement est nécessaire pour être rappelé.',
            'billing_email.email' => 'Saisissez une adresse e-mail valide.',
        ]);

        $saved = $this->carts->capture(
            Cart::content(),
            ['name' => $data['billing_name'] ?? null, 'email' => $data['billing_email'] ?? null, 'phone' => $data['billing_phone'] ?? null],
            Auth::id()
        );

        return response()->json(['saved' => $saved !== null]);
    }

    /**
     * Lien « Finaliser ma commande » des e-mails : remet les articles dans le panier puis ouvre /commande.
     */
    public function resume(string $token)
    {
        $abandoned = AbandonedCart::where('token', $token)->first();
        if ($abandoned === null || $abandoned->status === AbandonedCart::STATUS_RECOVERED) {
            return redirect()->route('front')->with('warning', __('Ce panier n’est plus disponible. Retrouvez nos produits dans la boutique.'));
        }

        if ($this->carts->restoreIntoCart($abandoned) === 0) {
            return redirect()->route('front')->with('warning', __('Les articles de ce panier ne sont plus disponibles.'));
        }

        return redirect()->route('checkout');
    }
}
