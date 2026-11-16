<?php

namespace App\Providers;

use App\Models\Admin\Order;
use App\Models\Admin\OrderDetails;
use App\Models\Stock\Article;
use App\Models\Stock\BonCommande;
use App\Models\Stock\Inventaire;
use App\Models\Stock\OrdreFabrication;
use App\Policies\Stock\ArticlePolicy;
use App\Policies\Stock\BonCommandePolicy;
use App\Policies\Stock\InventairePolicy;
use App\Policies\Stock\OrdreFabricationPolicy;
use App\Services\Stock\SaleStockAdapter;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\ServiceProvider;

/**
 * Branche le module Stock : politiques d'autorisation et adaptateur de vente (lignes de commande de la boutique).
 * Une erreur de stock ne bloque jamais une commande : elle est journalisée.
 */
class StockServiceProvider extends ServiceProvider
{
    public function register()
    {
        $this->app->singleton(\App\Services\Stock\StockSettings::class);
    }

    public function boot()
    {
        Gate::policy(Article::class, ArticlePolicy::class);
        Gate::policy(BonCommande::class, BonCommandePolicy::class);
        Gate::policy(Inventaire::class, InventairePolicy::class);
        Gate::policy(OrdreFabrication::class, OrdreFabricationPolicy::class);

        OrderDetails::created(fn (OrderDetails $ligne) => $this->sansBloquer(fn () => app(SaleStockAdapter::class)->enregistrerVente($ligne)));
        Order::updated(function (Order $commande) {
            if ($commande->wasChanged('Order_Status') && in_array((int) $commande->Order_Status, [ORDER_CANCELLED, ORDER_RETURN], true)) {
                $this->sansBloquer(fn () => app(SaleStockAdapter::class)->restituerCommande($commande));
            }
        });
    }

    private function sansBloquer(callable $action): void
    {
        try {
            $action();
        } catch (\Throwable $e) {
            Log::error('stock.adaptateur_vente', ['erreur' => get_class($e), 'message' => $e->getMessage()]);
        }
    }
}
