<?php

namespace Tests\Feature\Reviews;

use PHPUnit\Framework\Attributes\DataProvider;

use App\Models\Admin\Product;
use App\Models\ProductReview;
use App\Services\Reviews\ReviewService;
use Tests\Feature\ShopTestCase;

class ReviewModerationTest extends ShopTestCase
{
    private function payload(int $productId, array $override = []): array
    {
        return $override + ['product_id' => $productId, 'rating' => 5, 'feedback' => 'Très belle plaque, bien finie.'];
    }

    public function test_un_avis_depose_est_en_attente_et_invisible_publiquement()
    {
        $user = $this->makeUser();
        $productId = $this->makeProduct();

        $this->actingAs($user)->post('/compte/avis/enregistrer', $this->payload($productId))->assertRedirect();

        $review = ProductReview::firstOrFail();
        $this->assertSame(ProductReview::STATUS_PENDING, $review->status);
        $this->assertSame(0, Product::find($productId)->product_reviews()->count());
        $this->assertSame(0.0, (float) productReviewNumber($productId));
        $this->assertSame(0, productReviewerNumber($productId));
    }

    #[DataProvider('invalidRatings')]
    public function test_une_note_hors_de_1_a_5_est_refusee($rating)
    {
        $productId = $this->makeProduct();

        $this->actingAs($this->makeUser())->from('/x')->post('/compte/avis/enregistrer', $this->payload($productId, ['rating' => $rating]))
            ->assertSessionHasErrors('rating');

        $this->assertSame(0, ProductReview::count());
    }

    public static function invalidRatings(): array
    {
        return [[15], [55], [0], [6], [-1], ['abc'], [4.5]];
    }

    public function test_un_avis_trop_court_ou_sans_produit_est_refuse()
    {
        $productId = $this->makeProduct();
        $user = $this->makeUser();

        $this->actingAs($user)->post('/compte/avis/enregistrer', $this->payload($productId, ['feedback' => 'ok']))->assertSessionHasErrors('feedback');
        $this->actingAs($user)->post('/compte/avis/enregistrer', $this->payload(999999))->assertSessionHasErrors('product_id');
        $this->assertSame(0, ProductReview::count());
    }

    public function test_un_visiteur_non_connecte_ne_peut_pas_deposer_d_avis()
    {
        $this->post('/compte/avis/enregistrer', $this->payload($this->makeProduct()))->assertRedirect();

        $this->assertSame(0, ProductReview::count());
    }

    public function test_achat_verifie_seulement_pour_une_commande_payee_ou_livree_du_meme_client()
    {
        $service = app(ReviewService::class);
        $buyer = $this->makeUser();
        $other = $this->makeUser();
        $productId = $this->makeProduct();
        $order = $this->makeOrder($buyer, ['Payment_Status' => PAYMENT_PENDING]);
        $this->addLine($order, $productId);

        $this->assertFalse($service->hasPurchased($buyer->id, $productId), 'commande en attente de paiement');

        $order->update(['Payment_Status' => PAYMENT_SUCCESS]);
        $this->assertTrue($service->hasPurchased($buyer->id, $productId));
        $this->assertFalse($service->hasPurchased($other->id, $productId));
        $this->assertFalse($service->hasPurchased($buyer->id, $this->makeProduct('Autre')));

        $this->assertTrue($service->submit($buyer->id, $productId, 5, 'Très satisfait du résultat.')->verified_purchase);
        $this->assertFalse($service->submit($other->id, $productId, 4, 'Joli travail, merci.')->verified_purchase);
    }

    public function test_modifier_son_avis_le_remet_en_attente_sans_doublon()
    {
        $service = app(ReviewService::class);
        $user = $this->makeUser();
        $productId = $this->makeProduct();
        $review = $service->submit($user->id, $productId, 5, 'Excellent travail, merci.');
        $service->moderate($review, ProductReview::STATUS_APPROVED, 1);

        $service->submit($user->id, $productId, 3, 'Finalement moyen, après usage.');

        $this->assertSame(1, ProductReview::count());
        $fresh = ProductReview::first();
        $this->assertSame(ProductReview::STATUS_PENDING, $fresh->status);
        $this->assertSame(3, $fresh->rating);
        $this->assertNull($fresh->moderated_at);
    }

    public function test_seuls_les_avis_publies_comptent_dans_la_note_moyenne()
    {
        $productId = $this->makeProduct();
        $service = app(ReviewService::class);
        foreach ([[5, ProductReview::STATUS_APPROVED], [3, ProductReview::STATUS_APPROVED], [1, ProductReview::STATUS_PENDING], [1, ProductReview::STATUS_REJECTED]] as [$rating, $status]) {
            $review = $service->submit($this->makeUser()->id, $productId, $rating, 'Avis de test suffisamment long.');
            $service->moderate($review, $status, null);
        }

        $this->assertSame(2, Product::find($productId)->product_reviews()->count());
        $this->assertSame(4.0, (float) productReviewNumber($productId));
        $this->assertSame(2, productReviewerNumber($productId));
        $this->assertEquals(4, ProductReview::approved()->where('product_id', $productId)->avg('rating'));
    }

    public function test_l_admin_valide_et_rejette_les_avis_et_un_client_ne_peut_pas()
    {
        $this->seedFrontLayout();
        $productId = $this->makeProduct();
        $review = app(ReviewService::class)->submit($this->makeUser()->id, $productId, 4, 'Bon rapport qualité prix.');
        $admin = $this->makeAdmin();

        $this->actingAs($this->makeUser())->post(route('admin.reviews.approve', $review))->assertRedirect();
        $this->assertSame(ProductReview::STATUS_PENDING, $review->fresh()->status);

        $this->actingAs($admin)->get('/admin/avis')->assertOk()->assertSee('Avis clients')->assertSee('Bon rapport qualité prix.');
        $this->actingAs($admin)->post(route('admin.reviews.approve', $review))->assertRedirect();
        $this->assertSame(ProductReview::STATUS_APPROVED, $review->fresh()->status);
        $this->assertSame($admin->id, (int) $review->fresh()->moderated_by);
        $this->assertSame(1, Product::find($productId)->product_reviews()->count());

        $this->actingAs($admin)->post(route('admin.reviews.reject', $review))->assertRedirect();
        $this->assertSame(ProductReview::STATUS_REJECTED, $review->fresh()->status);
        $this->assertSame(0, Product::find($productId)->product_reviews()->count());
    }

    public function test_la_fiche_produit_n_expose_aggregate_rating_qu_avec_un_avis_publie()
    {
        $this->seedFrontLayout();
        $productId = $this->makeProduct();
        $slug = Product::find($productId)->en_Product_Slug;
        $review = app(ReviewService::class)->submit($this->makeUser()->id, $productId, 4, 'Bon rapport qualité prix.');

        $this->get('/produit/' . $slug)->assertOk()->assertDontSee('AggregateRating', false)->assertDontSee('class="badge-verified"', false)
            ->assertDontSee('Bon rapport qualité prix.');

        app(ReviewService::class)->moderate($review, ProductReview::STATUS_APPROVED, null);
        $this->get('/produit/' . $slug)->assertOk()->assertSee('AggregateRating', false)->assertSee('Bon rapport qualité prix.');
    }
}
