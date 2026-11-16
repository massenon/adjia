<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;

class RouteServiceProvider extends ServiceProvider
{
    /**
     * The path to the "home" route for your application.
     *
     * This is used by Laravel authentication to redirect users after login.
     *
     * @var string
     */
    public const HOME = '/home';

    /**
     * The controller namespace for the application.
     *
     * When present, controller route declarations will automatically be prefixed with this namespace.
     *
     * @var string|null
     */
    // protected $namespace = 'App\\Http\\Controllers';

    /**
     * Define your route model bindings, pattern filters, etc.
     *
     * @return void
     */
    public function boot()
    {
        $this->configureRateLimiting();

        $this->routes(function () {
            Route::prefix('api')
                ->middleware('api')
                ->namespace($this->namespace)
                ->group(base_path('routes/api.php'));

            Route::middleware('web')
                ->namespace($this->namespace)
                ->group(base_path('routes/web.php'));
        });

            Route::middleware('web')
                ->namespace($this->namespace)
                ->group(base_path('routes/admin/admin.php'));

            // Modules ajoutés par la refonte (un fichier par domaine, pour éviter les conflits de fusion)
            foreach (['payments', 'admin/crm', 'emails', 'formations', 'admin/formations', 'devis', 'admin/devis', 'realisations', 'admin/realisations', 'facturation', 'admin/facturation', 'admin/stock', 'admin/caisse', 'chat', 'admin/chat', 'admin/comptabilite'] as $module) {
                if (file_exists(base_path("routes/{$module}.php"))) {
                    Route::middleware('web')->group(base_path("routes/{$module}.php"));
                }
            }

    }

    /**
     * Configure the rate limiters for the application.
     *
     * @return void
     */
    protected function configureRateLimiting()
    {
        // Synchronisation des ventes de la caisse : par caissier, large pour un renvoi par lots après une longue coupure.
        RateLimiter::for('caisse-sync', fn (Request $request) => Limit::perMinute(30)->by('caisse-sync:' . ($request->user()?->id ?: $request->ip())));
        // Ré-authentification de l'écran de caisse (session expirée) : protège contre les essais de mots de passe.
        RateLimiter::for('caisse-reauth', fn (Request $request) => Limit::perMinute(6)->by('caisse-reauth:' . $request->ip()));

        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by(optional($request->user())->id ?: $request->ip());
        });
    }
}
