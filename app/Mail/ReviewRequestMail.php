<?php

namespace App\Mail;

use App\Models\Admin\Order;
use App\Support\Emails\EmailBrand;
use App\Support\Emails\OrderSummary;

/** Demande d'avis envoyée quelques jours après la livraison. */
class ReviewRequestMail extends BrandedMail
{
    public function __construct(public Order $order)
    {
    }

    public function isCommercial(): bool
    {
        return true;
    }

    protected function template(): string
    {
        return 'demande-avis';
    }

    protected function subjectLine(): string
    {
        return 'Votre commande vous plaît-elle ?';
    }

    protected function preheader(): string
    {
        return 'Votre avis aide les prochains clients à bien choisir.';
    }

    protected function data(): array
    {
        $summary = new OrderSummary($this->order);
        $products = $this->order->order_details
            ->filter(fn ($line) => $line->product)
            ->unique('Product_Id')
            ->map(fn ($line) => [
                'name' => $line->Product_Name,
                'url' => route('single.product', $line->product->en_Product_Slug) . '#tab-reviews',
            ])->values()->all();

        return [
            'order' => $this->order,
            'firstName' => $summary->firstName(),
            'products' => $products,
            'ctaUrl' => $products[0]['url'] ?? EmailBrand::current()->siteUrl,
        ];
    }
}
