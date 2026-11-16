<?php

namespace App\Providers;

use App\Models\Admin\Order;
use App\Models\Admin\Subscribe;
use App\Models\Language;
use App\Models\Menu;
use App\Models\Setting;
use App\Services\Crm\ClientSynchroniseur;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        Schema::defaultStringLength(191);

        $this->synchroniserCrm();

        if (file_exists(storage_path('installed'))) {

            try {
                $language = Setting::where('slug', 'default_language')->first();
                if ($language) {
                    $locale = $language->value;

                    $lang = Language::where('locale', $locale)->first();
                    session(['APP_LOCALE' => $locale, 'lang_dir' => $lang->direction]);

                    $all_menus = Menu::where('is_static', INACTIVE)->with('submenus')->latest()->get();
                    $allsettings = allsetting();
                    view()->share(['all_menus' => $all_menus, 'allsettings' => $allsettings]);
                }
            } catch (\Exception $e) {
                //
            }


        }
    }

    /** Alimente le CRM à chaque commande boutique et inscription newsletter, sans jamais bloquer le parcours client. */
    private function synchroniserCrm(): void
    {
        $synchroniser = fn (string $methode) => function ($modele) use ($methode) {
            try {
                app(ClientSynchroniseur::class)->$methode($modele);
            } catch (\Throwable $e) {
                report($e);
            }
        };

        Order::created($synchroniser('depuisCommande'));
        Subscribe::created($synchroniser('depuisAbonne'));
    }
}
