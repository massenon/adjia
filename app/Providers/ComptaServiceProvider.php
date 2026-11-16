<?php

namespace App\Providers;

use App\Models\Caisse\Mouvement as MouvementCaisse;
use App\Models\Caisse\Session;
use App\Models\Compta\Ecriture;
use App\Models\Facturation\Document;
use App\Models\Facturation\Paiement;
use App\Models\Stock\Mouvement as MouvementStock;
use App\Policies\EcriturePolicy;
use App\Services\Compta\AccountMapping;
use App\Services\Compta\ComptaSettings;
use App\Services\Compta\Comptabilisation;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

/**
 * Branche la comptabilité sur les autres modules : à chaque événement (facture ou avoir émis, paiement, réception d'achat,
 * mouvement et clôture de caisse) l'écriture correspondante est créée. Une erreur de comptabilisation est journalisée et ne
 * bloque jamais l'opération d'origine (voir Comptabilisation).
 */
class ComptaServiceProvider extends ServiceProvider
{
    public function register()
    {
        $this->app->singleton(AccountMapping::class);
        $this->app->singleton(ComptaSettings::class);
    }

    public function boot()
    {
        Gate::policy(Ecriture::class, EcriturePolicy::class);

        Document::updated(function (Document $document) {
            if ($document->wasChanged('statut') && $document->getOriginal('statut') === Document::BROUILLON) {
                app(Comptabilisation::class)->document($document);
            }
        });
        Paiement::created(fn (Paiement $paiement) => app(Comptabilisation::class)->paiement($paiement));
        Paiement::deleted(fn (Paiement $paiement) => app(Comptabilisation::class)->paiementSupprime($paiement));
        MouvementStock::created(function (MouvementStock $mouvement) {
            if ($mouvement->type === MouvementStock::ENTREE_ACHAT) {
                app(Comptabilisation::class)->receptionAchat($mouvement);
            }
        });
        MouvementCaisse::created(fn (MouvementCaisse $mouvement) => app(Comptabilisation::class)->mouvementCaisse($mouvement));
        Session::updated(function (Session $session) {
            if ($session->wasChanged('statut') && $session->statut === Session::CLOTUREE) {
                app(Comptabilisation::class)->clotureCaisse($session);
            }
        });
    }
}
