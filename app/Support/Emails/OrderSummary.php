<?php

namespace App\Support\Emails;

use App\Models\Admin\Order;

/**
 * Données d'une commande prêtes à être affichées dans un e-mail (destinataire, lignes, totaux).
 */
class OrderSummary
{
    public const PAYMENT_LABELS = [
        FEDAPAY => 'Paiement en ligne FedaPay (Mobile Money ou carte)',
        KKIAPAY => 'Paiement en ligne KKiaPay (Mobile Money ou carte)',
        WHATSAPP => 'Finalisation par WhatsApp avec notre équipe',
        COD => 'Paiement à la livraison',
        BANK_TRANSFER => 'Virement bancaire',
    ];

    public function __construct(private Order $order)
    {
        $order->loadMissing('order_details', 'user');
    }

    public function email(): ?string
    {
        foreach ([$this->address('billing_address')['email'] ?? null, optional($this->order->user)->email, $this->address('shipping_address')['email'] ?? null] as $email) {
            if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                return $email;
            }
        }

        return null;
    }

    public function fullName(): string
    {
        return trim((string) ($this->address('billing_address')['name'] ?? optional($this->order->user)->name ?? ''));
    }

    public function firstName(): string
    {
        return trim(explode(' ', $this->fullName())[0]);
    }

    public function paymentLabel(): string
    {
        return self::PAYMENT_LABELS[$this->order->Payment_Method] ?? 'Paiement en ligne';
    }

    /** Lien du bouton unique des e-mails de commande : espace client, ou WhatsApp pour un client sans compte. */
    public function ctaFor(string $memberLabel): array
    {
        if ($this->order->User_Id) {
            return [route('user.profile.myOrder'), $memberLabel];
        }
        $brand = EmailBrand::current();
        $url = $brand->whatsappUrl('Bonjour, je vous écris au sujet de ma commande ' . $this->order->Order_Number . '.');

        return [$url ?? $brand->siteUrl, $url ? 'Écrire à l’atelier sur WhatsApp' : 'Visiter la boutique'];
    }

    /** @return array<int, array{name: string, qty: string, total: string, image: ?string, options: string}> */
    public function items(): array
    {
        return $this->order->order_details->map(fn ($line) => [
            'name' => (string) $line->Product_Name,
            'qty' => rtrim(rtrim(number_format((float) $line->Quantity, 2, ',', ''), '0'), ','),
            'total' => Fcfa::format($line->Total_Price),
            'image' => $line->Image ? url(IMG_PRODUCT_PATH . $line->Image) : null,
            'options' => implode(' · ', array_filter([$line->Size])),
        ])->all();
    }

    /** @return array<int, array{0: string, 1: string, 2?: bool}> */
    public function totals(): array
    {
        $o = $this->order;
        $rows = [['Sous-total', Fcfa::format($o->Sub_Total)]];
        if ((float) $o->Delivery_Charge > 0) {
            $rows[] = ['Livraison', Fcfa::format($o->Delivery_Charge)];
        }
        if ((float) $o->Tax > 0) {
            $rows[] = ['Taxes', Fcfa::format($o->Tax)];
        }
        if ((float) $o->Coupon_Amount > 0) {
            $rows[] = ['Réduction', '-' . Fcfa::format($o->Coupon_Amount)];
        }
        $rows[] = ['Total', Fcfa::format($o->Grand_Total), true];

        return $rows;
    }

    private function address(string $column): array
    {
        return json_decode((string) $this->order->$column, true) ?: [];
    }
}
