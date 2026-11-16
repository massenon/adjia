<?php

namespace App\Services\Reviews;

use App\Models\Admin\Order;
use App\Models\Admin\OrderDetails;
use App\Models\ProductReview;

/**
 * Règles métier des avis clients : dépôt (toujours « en attente »), achat vérifié, modération.
 */
class ReviewService
{
    /**
     * Enregistre l'avis d'un client (un seul par produit). Une modification repasse l'avis en attente :
     * le texte publié doit toujours avoir été relu.
     */
    public function submit(int $userId, int $productId, int $rating, string $feedback): ProductReview
    {
        $review = ProductReview::firstOrNew(['user_id' => $userId, 'product_id' => $productId]);
        $review->fill([
            'rating' => $rating,
            'feedback' => trim($feedback),
            'status' => ProductReview::STATUS_PENDING,
            'verified_purchase' => $this->hasPurchased($userId, $productId),
        ]);
        $review->moderated_at = null;
        $review->moderated_by = null;
        $review->save();

        return $review;
    }

    /** Le client a-t-il une commande payée ou livrée contenant ce produit ? */
    public function hasPurchased(int $userId, int $productId): bool
    {
        return OrderDetails::where('Product_Id', $productId)
            ->whereIn('Order_Id', Order::where('User_Id', $userId)
                ->where(fn ($q) => $q->where('Payment_Status', PAYMENT_SUCCESS)->orWhere('Order_Status', ORDER_DELIVERED))
                ->select('id'))
            ->exists();
    }

    public function moderate(ProductReview $review, string $status, ?int $adminId): ProductReview
    {
        $review->status = $status;
        $review->moderated_at = now();
        $review->moderated_by = $adminId;
        $review->save();

        return $review;
    }
}
