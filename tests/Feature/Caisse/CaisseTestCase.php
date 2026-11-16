<?php

namespace Tests\Feature\Caisse;

use App\Models\Caisse\PointVente;
use App\Models\Caisse\Session;
use App\Models\Stock\Article;
use App\Models\User;
use App\Services\Caisse\CashSessionService;
use App\Services\Caisse\PosSaleService;
use App\Services\Facturation\Parametres;
use Database\Seeders\CaissePermissionsSeeder;
use Database\Seeders\FacturationPermissionsSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\PermissionRegistrar;
use Tests\Feature\Stock\StockTestCase;

/** Base des tests de la caisse : stock par défaut, points de vente Atelier/Boutique, caissier « Super Admin » avec toutes les permissions. */
abstract class CaisseTestCase extends StockTestCase
{
    protected User $caissier;

    protected function setUp(): void
    {
        parent::setUp();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->seed(FacturationPermissionsSeeder::class);
        $this->seed(CaissePermissionsSeeder::class);
        $this->caissier = $this->superAdmin();
        app(Parametres::class)->enregistrer(['tva_active' => '1', 'tva_taux' => '18', 'raison_sociale' => 'ADJIA Test']);
    }

    protected function pv(string $code = 'atelier'): PointVente
    {
        return PointVente::where('code', $code)->firstOrFail();
    }

    protected function ouvrirCaisse(string $code = 'atelier', int $fond = 10000, ?User $user = null): Session
    {
        return app(CashSessionService::class)->ouvrir($this->pv($code), $user ?? $this->caissier, $fond);
    }

    /** Produit du catalogue (stock fictif 999 comme les produits fabriqués sur commande). */
    protected function produit(int $prix = 10000, string $nom = 'Plaque gravée'): int
    {
        return DB::table('products')->insertGetId([
            'en_Product_Name' => $nom, 'fr_Product_Name' => $nom, 'en_Product_Slug' => 'p-' . Str::random(8), 'fr_Product_Slug' => 'p-' . Str::random(8),
            'en_About' => '', 'fr_About' => '', 'en_Description' => '', 'fr_Description' => '', 'en_AdditionalInformation' => '', 'fr_AdditionalInformation' => '',
            'en_ShippingReturn' => '', 'fr_ShippingReturn' => '', 'Price' => $prix, 'Discount_Price' => $prix, 'Primary_Image' => 'x.jpg', 'Voucher' => '',
            'Quantity' => 999, 'Status' => 1, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    /** Article de stock suivi, lié à un produit, avec un stock initial dans l'emplacement du point de vente. */
    protected function articleSuivi(int $produitId, string $quantite = '10', string $pv = 'atelier'): Article
    {
        $article = $this->article(['produit_id' => $produitId, 'suivre_ventes' => true, 'type' => 'produit_fini']);
        app(\App\Services\Stock\StockService::class)->entree($article->id, $this->pv($pv)->emplacement_id, $quantite, 'entree_achat', ['cout' => 1000]);

        return $article->refresh();
    }

    /** Vente prête à être validée (espèces exactes, TVA 18 %) ; $surcharge remplace les clés de premier niveau. */
    protected function charge(Session $session, array $lignes, array $paiements, array $surcharge = []): array
    {
        return $surcharge + [
            'uuid' => (string) Str::uuid(), 'point_vente_id' => $session->point_vente_id, 'session_id' => $session->id, 'vendu_le' => now()->toIso8601String(),
            'hors_ligne' => false, 'lignes' => $lignes, 'paiements' => $paiements,
        ];
    }

    protected function valider(array $charge, ?User $user = null)
    {
        return app(PosSaleService::class)->valider($charge, $user ?? $this->caissier);
    }

    protected function ligne(int $produitId, string $quantite = '1', int $prix = 10000, string $remise = '0'): array
    {
        return ['produit_id' => $produitId, 'quantite' => $quantite, 'prix_unitaire' => $prix, 'remise' => $remise];
    }
}
