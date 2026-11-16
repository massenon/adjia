<?php

namespace App\Http\Services;

use App\Http\Services\Payments\OrderPaymentGateway;
use App\Models\Admin\Order;
use App\Models\Setting;
use Illuminate\Support\Collection;

/**
 * Commande par WhatsApp : aucune clé requise, le numéro vient du réglage « whatsapp »
 * (repli sur « call_us ») de la table settings.
 */
class WhatsappOrderService implements OrderPaymentGateway
{
    public function isConfigured(): bool
    {
        return $this->number() !== '';
    }

    /**
     * Numéro au format international sans « + » ni séparateurs (ex. 22963778779).
     */
    public function number(): string
    {
        $settings = Setting::whereIn('slug', ['whatsapp', 'call_us'])->pluck('value', 'slug');
        foreach (['whatsapp', 'call_us'] as $slug) {
            $digits = preg_replace('/\D+/', '', (string) ($settings[$slug] ?? ''));
            if ($digits !== '') {
                return $digits;
            }
        }

        return '';
    }

    public function initiate(Order $order): string
    {
        return $this->link($this->orderMessage($order));
    }

    public function link(string $message): string
    {
        return 'https://wa.me/' . $this->number() . '?text=' . rawurlencode($message);
    }

    /**
     * Lien « Commander via WhatsApp » pour un panier (sans commande enregistrée).
     *
     * @param Collection $cartItems Contenu du panier (Cart::content())
     */
    public function cartLink(Collection $cartItems): string
    {
        $lines = $cartItems->map(function ($item) {
            return $this->itemLine($item->name, $item->qty, [$item->options->size ?? null], $item->price * $item->qty);
        })->all();
        $total = $cartItems->sum(function ($item) {
            return $item->price * $item->qty;
        });

        return $this->link(implode("\n", array_merge(
            ['Bonjour ADJIA Company, je souhaite commander les articles suivants :', ''],
            $lines,
            ['', 'Sous-total : ' . $this->money($total) . ' (hors livraison)']
        )));
    }

    public function orderMessage(Order $order): string
    {
        $order->loadMissing('order_details', 'user');
        $billing = json_decode((string) $order->billing_address, true) ?: [];
        $shipping = json_decode((string) $order->shipping_address, true) ?: [];
        $phone = $billing['phone'] ?? optional($order->user)->Number;
        $address = implode(', ', array_filter([
            $shipping['street'] ?? null,
            $shipping['state'] ?? null,
            $shipping['zipcode'] ?? null,
            $shipping['country'] ?? null,
        ]));

        $lines = ['Bonjour ADJIA Company, je souhaite finaliser ma commande.', '', 'Commande n° ' . $order->Order_Number, ''];
        foreach ($order->order_details as $detail) {
            $lines[] = $this->itemLine($detail->Product_Name, $detail->Quantity, [$detail->Size, $detail->Color], $detail->Total_Price);
        }
        $lines[] = '';
        if ((float) $order->Delivery_Charge > 0) {
            $lines[] = 'Livraison : ' . $this->money($order->Delivery_Charge);
        }
        $lines[] = 'Total à payer : ' . $this->money($order->Grand_Total);
        $lines[] = '';
        $lines[] = 'Nom : ' . ($billing['name'] ?? optional($order->user)->name);
        if ($phone) {
            $lines[] = 'Téléphone : ' . $phone;
        }
        if ($address !== '') {
            $lines[] = 'Adresse de livraison : ' . $address;
        }

        return implode("\n", $lines);
    }

    /**
     * @param array $options Taille, couleur… (les valeurs vides sont ignorées)
     */
    private function itemLine(string $name, $qty, array $options, $total): string
    {
        $options = array_filter($options);

        return '- ' . (float) $qty . ' x ' . $name
            . ($options ? ' (' . implode(', ', $options) . ')' : '')
            . ' : ' . $this->money($total);
    }

    private function money($amount): string
    {
        return number_format((float) $amount, 0, ',', ' ') . ' FCFA';
    }
}
