<?php

namespace App\Services\Emails;

use App\Models\AbandonedCart;
use App\Models\Admin\Order;
use App\Models\Admin\Product;
use App\Models\Crm\Relance;
use Gloudemans\Shoppingcart\Facades\Cart;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Persistance des paniers dont le client a consenti à être relancé, et reprise du panier depuis le lien reçu.
 * L'instantané vient toujours du panier de la session (jamais du navigateur) ; les prix sont relus à la reprise.
 */
class AbandonedCartService
{
    public const SESSION_KEY = 'abandoned_cart_token';

    public function __construct(private EmailOptOutService $optOuts)
    {
    }

    /**
     * Enregistre (ou met à jour) l'instantané du panier de la session pour ce contact consentant.
     *
     * @param array{name?: ?string, email?: ?string, phone?: ?string} $contact
     */
    public function capture(Collection $cartItems, array $contact, ?int $userId, ?Order $order = null): ?AbandonedCart
    {
        $email = EmailOptOutService::normalize($contact['email'] ?? null) ?: null;
        $phone = trim((string) ($contact['phone'] ?? '')) ?: null;
        if ($cartItems->isEmpty() || ($email === null && $phone === null) || $this->optOuts->isOptedOut($email)) {
            return null;
        }

        $items = $this->snapshot($cartItems);
        $cart = AbandonedCart::where('token', session(self::SESSION_KEY))->where('status', AbandonedCart::STATUS_ACTIVE)->first();
        $changed = $cart === null || $cart->items !== $items;

        $cart = $cart ?? new AbandonedCart(['token' => Str::random(40), 'consent_at' => now(), 'last_activity_at' => now()]);
        $cart->fill([
            'user_id' => $userId,
            'order_id' => $order?->id ?? $cart->order_id,
            'name' => trim((string) ($contact['name'] ?? '')) ?: $cart->name,
            'email' => $email,
            'phone' => $phone,
            'items' => $items,
            'total' => collect($items)->sum(fn ($i) => $i['price'] * $i['qty']),
        ]);
        if ($changed) {
            $cart->last_activity_at = now();
        }
        $cart->save();
        session([self::SESSION_KEY => $cart->token]);

        return $cart;
    }

    /**
     * Remet les articles du panier relancé dans le panier de la session. Prix et visuels sont relus
     * dans le catalogue ; les produits supprimés sont ignorés. Retourne le nombre d'articles remis.
     */
    public function restoreIntoCart(AbandonedCart $abandoned): int
    {
        $restored = 0;
        foreach ($abandoned->items as $item) {
            $product = Product::find($item['product_id']);
            if ($product === null) {
                continue;
            }
            Cart::add([
                'id' => $product->id,
                'name' => $product->en_Product_Name,
                'qty' => max(1, (int) $item['qty']),
                'price' => $product->Discount_Price,
                'weight' => $product->Price,
                'options' => [
                    'size' => $item['size'] ?? 0,
                    'color' => $item['color'] ?? 0,
                    'image' => $product->Primary_Image,
                    'slug' => $product->en_Product_Slug,
                    'discount_price' => $product->Discount_Price,
                    'item_tag' => $product->ItemTag,
                    'discount_parcent' => $product->Discount,
                    'voucher' => $product->Voucher,
                ],
            ]);
            $restored++;
        }
        if ($abandoned->isActive()) {
            session([self::SESSION_KEY => $abandoned->token]);
        }

        return $restored;
    }

    /** Clôture le panier (commande payée) et annule la relance CRM encore à faire. Idempotent. */
    public function markRecovered(AbandonedCart $cart): void
    {
        if (! $cart->isActive()) {
            return;
        }
        $cart->update(['status' => AbandonedCart::STATUS_RECOVERED, 'recovered_at' => now()]);
        if ($cart->crm_relance_id) {
            Relance::where('id', $cart->crm_relance_id)->where('statut', 'a_faire')->update(['statut' => 'annule']);
        }
    }

    /** @return array<int, array{product_id: int, name: string, qty: int, price: float, size: ?string, color: ?string, image: ?string, slug: ?string}> */
    private function snapshot(Collection $cartItems): array
    {
        return $cartItems->map(fn ($item) => [
            'product_id' => (int) $item->id,
            'name' => (string) $item->name,
            'qty' => (int) $item->qty,
            'price' => (float) $item->price,
            'size' => $item->options->size ? (string) $item->options->size : null,
            'color' => $item->options->color ? (string) $item->options->color : null,
            'image' => $item->options->image ?? null,
            'slug' => $item->options->slug ?? null,
        ])->values()->all();
    }
}
