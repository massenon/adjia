<?php

namespace App\Providers;

use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        \App\Models\Facturation\Document::class => \App\Policies\DocumentPolicy::class,
        \App\Models\Caisse\Vente::class => \App\Policies\Caisse\VentePolicy::class,
        \App\Models\Caisse\Session::class => \App\Policies\Caisse\SessionPolicy::class,
    ];

    /**
     * Register any authentication / authorization services.
     *
     * @return void
     */
    public function boot()
    {
        $this->registerPolicies();

        //
    }
}
