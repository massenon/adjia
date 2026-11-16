<?php

namespace App\Mail;

use App\Models\AbandonedCart;
use App\Support\Emails\EmailBrand;
use App\Support\Emails\Fcfa;
use InvalidArgumentException;

/**
 * Séquence de relance d'un panier non finalisé : étape 1 (environ 1 h), 2 (24 h), 3 (72 h).
 * Aucune remise ni urgence inventées : on rappelle la sélection et on propose de l'aide.
 */
class AbandonedCartMail extends BrandedMail
{
    public function __construct(public AbandonedCart $cart, public int $step)
    {
        if ($step < 1 || $step > AbandonedCart::MAX_EMAILS) {
            throw new InvalidArgumentException('Étape de relance inconnue : ' . $step);
        }
    }

    public function isCommercial(): bool
    {
        return true;
    }

    protected function template(): string
    {
        return 'relance-panier';
    }

    protected function subjectLine(): string
    {
        $name = $this->cart->firstName();

        return match ($this->step) {
            1 => ($name !== '' ? $name . ', votre' : 'Votre') . ' sélection vous attend',
            2 => 'Une question avant de commander ?',
            default => 'Votre sélection est toujours dans votre panier',
        };
    }

    protected function preheader(): string
    {
        return match ($this->step) {
            1 => 'Reprenez votre commande là où vous vous êtes arrêté.',
            2 => 'Dimensions, couleurs, texte à graver : nous vous aidons à finaliser.',
            default => 'Un dernier rappel, sans engagement.',
        };
    }

    protected function data(): array
    {
        $brand = EmailBrand::current();
        $items = collect($this->cart->items)->map(fn (array $item) => [
            'name' => $item['name'],
            'qty' => $item['qty'],
            'total' => Fcfa::format($item['price'] * $item['qty']),
            'image' => ! empty($item['image']) ? url(IMG_PRODUCT_PATH . $item['image']) : null,
            'options' => ! empty($item['size']) ? (string) $item['size'] : '',
        ])->all();

        $lines = collect($this->cart->items)->map(fn (array $i) => '- ' . $i['qty'] . ' x ' . $i['name'])->implode("\n");

        return [
            'cart' => $this->cart,
            'step' => $this->step,
            'firstName' => $this->cart->firstName(),
            'items' => $items,
            'totals' => [['Total des articles', Fcfa::format($this->cart->total), true]],
            'ctaUrl' => route('emails.cart.resume', $this->cart->token),
            'whatsappUrl' => $brand->whatsappUrl("Bonjour, j’ai une question avant de finaliser ma commande :\n" . $lines),
            'quoteUrl' => $brand->whatsappUrl("Bonjour, je souhaite un devis pour :\n" . $lines),
        ];
    }
}
