<?php

namespace App\Support\Emails;

use App\Mail\AbandonedCartMail;
use App\Mail\BrandedMail;
use App\Mail\ContactAutoReplyMail;
use App\Mail\NewsletterWelcomeMail;
use App\Mail\OrderConfirmationMail;
use App\Mail\OrderStatusMail;
use App\Mail\PaymentReceivedMail;
use App\Mail\ReviewRequestMail;
use App\Models\AbandonedCart;
use App\Models\Admin\Order;
use App\Models\Admin\OrderDetails;
use App\Models\Admin\Product;
use App\Models\Front\Contactus;

/**
 * E-mails d'exemple avec des données factices (jamais enregistrées) pour l'aperçu admin et les tests de rendu.
 */
class EmailSamples
{
    /** @return array<string, string> clé => libellé affiché dans l'aperçu */
    public static function labels(): array
    {
        return [
            'confirmation' => 'Confirmation de commande',
            'paiement' => 'Paiement reçu',
            'fabrication' => 'Commande en fabrication',
            'expedition' => 'Commande expédiée',
            'livraison' => 'Commande livrée',
            'relance-1' => 'Relance panier 1 (environ 1 h)',
            'relance-2' => 'Relance panier 2 (24 h)',
            'relance-3' => 'Relance panier 3 (72 h)',
            'avis' => 'Demande d’avis',
            'newsletter' => 'Bienvenue newsletter',
            'contact' => 'Réponse au formulaire de contact',
        ];
    }

    public static function make(string $key): ?BrandedMail
    {
        $mail = match ($key) {
            'confirmation' => new OrderConfirmationMail(self::order()),
            'paiement' => new PaymentReceivedMail(self::order(paid: true)),
            'fabrication' => new OrderStatusMail(self::order(paid: true), ORDER_PROCESSING),
            'expedition' => new OrderStatusMail(self::order(paid: true), ORDER_SHIPPED),
            'livraison' => new OrderStatusMail(self::order(paid: true), ORDER_DELIVERED),
            'relance-1' => new AbandonedCartMail(self::cart(), 1),
            'relance-2' => new AbandonedCartMail(self::cart(), 2),
            'relance-3' => new AbandonedCartMail(self::cart(), 3),
            'avis' => new ReviewRequestMail(self::order(paid: true)),
            'newsletter' => new NewsletterWelcomeMail(),
            'contact' => new ContactAutoReplyMail(new Contactus([
                'FirstName' => 'Awa',
                'LastName' => 'Exemple',
                'Message' => "Bonjour, je souhaite une enseigne lumineuse pour ma boutique.\nPouvez-vous me proposer un devis ?",
            ])),
            default => null,
        };

        return $mail?->withRecipient('client@exemple.test');
    }

    private static function order(bool $paid = false): Order
    {
        $order = new Order([
            'Order_Number' => 'DEMO42',
            'billing_address' => json_encode(['name' => 'Awa Exemple', 'email' => 'client@exemple.test', 'phone' => '+22900000000']),
            'Sub_Total' => 47000,
            'Delivery_Charge' => 2000,
            'Tax' => 0,
            'Coupon_Amount' => 0,
            'Grand_Total' => 49000,
            'Payment_Method' => FEDAPAY,
            'Payment_Status' => $paid ? PAYMENT_SUCCESS : PAYMENT_PENDING,
            'Order_Status' => ORDER_PENDING,
        ]);
        $product = new Product(['en_Product_Slug' => 'exemple']);
        $lines = collect([
            new OrderDetails(['Product_Name' => 'Enseigne lumineuse sur mesure', 'Quantity' => 1, 'Price' => 35000, 'Total_Price' => 35000, 'Size' => '80 x 40 cm']),
            new OrderDetails(['Product_Name' => 'Plaque gravée', 'Quantity' => 2, 'Price' => 6000, 'Total_Price' => 12000]),
        ])->each(fn ($line) => $line->setRelation('product', $product));

        return $order->setRelation('order_details', $lines)->setRelation('user', null);
    }

    private static function cart(): AbandonedCart
    {
        return new AbandonedCart([
            'token' => str_repeat('a', 40),
            'name' => 'Awa Exemple',
            'email' => 'client@exemple.test',
            'total' => 47000,
            'items' => [
                ['product_id' => 1, 'name' => 'Enseigne lumineuse sur mesure', 'qty' => 1, 'price' => 35000, 'size' => '80 x 40 cm', 'color' => null, 'image' => null, 'slug' => 'exemple'],
                ['product_id' => 2, 'name' => 'Plaque gravée', 'qty' => 2, 'price' => 6000, 'size' => null, 'color' => null, 'image' => null, 'slug' => 'exemple'],
            ],
        ]);
    }
}
