<?php

use App\Http\Controllers\Admin\Caisse\ApiController;
use App\Http\Controllers\Admin\Caisse\DashboardController;
use App\Http\Controllers\Admin\Caisse\MouvementController;
use App\Http\Controllers\Admin\Caisse\ParametresController;
use App\Http\Controllers\Admin\Caisse\PosController;
use App\Http\Controllers\Admin\Caisse\ReauthController;
use App\Http\Controllers\Admin\Caisse\SessionController;
use App\Http\Controllers\Admin\Caisse\VenteController;
use Illuminate\Support\Facades\Route;

/*
| Module Caisse (POS en ligne et hors ligne). Chaque route porte une permission spatie (database/seeders/CaissePermissionsSeeder.php) ;
| VentePolicy et SessionPolicy contrôlent en plus l'état de la vente ou de la session.
*/
Route::prefix('admin/caisse')->as('admin.caisse.')->middleware('web')->group(function () {
    // Public : le Service Worker, son manifeste et la page de repli doivent rester joignables session expirée ou réseau instable.
    // Ils ne contiennent aucune donnée : uniquement la liste des fichiers de l'interface.
    Route::get('sw.js', [PosController::class, 'serviceWorker'])->name('sw');
    Route::get('manifest.webmanifest', [PosController::class, 'manifest'])->name('manifest');
    Route::get('hors-ligne', [PosController::class, 'horsLigne'])->name('hors-ligne');
    Route::post('api/reauth', [ReauthController::class, 'store'])->name('api.reauth')->middleware('throttle:caisse-reauth');

    Route::middleware(['auth', 'is_admin', 'admin.locale'])->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard')->middleware('permission:caisse-rapports');

        // Écran de caisse
        Route::get('pos', [PosController::class, 'index'])->name('pos')->middleware('permission:caisse-vendre');

        // API JSON de la caisse (catalogue versionné, synchronisation idempotente, session, mouvements, PIN)
        Route::prefix('api')->as('api.')->group(function () {
            Route::get('etat', [ApiController::class, 'etat'])->name('etat')->middleware('permission:caisse-vendre');
            Route::get('jeton', [ApiController::class, 'jeton'])->name('jeton')->middleware('permission:caisse-vendre');
            Route::get('catalogue', [ApiController::class, 'catalogue'])->name('catalogue')->middleware('permission:caisse-vendre');
            Route::get('parametres', [ApiController::class, 'parametres'])->name('parametres')->middleware('permission:caisse-vendre');
            Route::get('clients', [ApiController::class, 'clients'])->name('clients')->middleware('permission:caisse-vendre');
            Route::post('ventes/sync', [ApiController::class, 'sync'])->name('ventes.sync')->middleware(['permission:caisse-vendre', 'throttle:caisse-sync']);
            Route::post('sessions/ouvrir', [SessionController::class, 'ouvrir'])->name('sessions.ouvrir')->middleware('permission:caisse-vendre');
            Route::post('sessions/{session}/cloturer', [SessionController::class, 'cloturer'])->name('sessions.cloturer')->middleware('permission:caisse-cloturer');
            Route::post('sessions/{session}/mouvements', [MouvementController::class, 'store'])->name('mouvements.store')->middleware('permission:caisse-vendre');
            Route::post('pin/verifier', [ApiController::class, 'verifierPin'])->name('pin.verifier')->middleware('permission:caisse-vendre');
        });

        // Historique des ventes, ticket, reçus, retours
        Route::get('ventes', [VenteController::class, 'index'])->name('ventes.index')->middleware('permission:caisse-voir');
        Route::get('ventes/export', [VenteController::class, 'export'])->name('ventes.export')->middleware('permission:caisse-rapports');
        Route::prefix('ventes/{vente}')->where(['vente' => '[0-9]+'])->group(function () {
            Route::get('/', [VenteController::class, 'show'])->name('ventes.show')->middleware('permission:caisse-voir');
            Route::get('ticket', [VenteController::class, 'ticket'])->name('ventes.ticket')->middleware('permission:caisse-voir');
            Route::get('recu.pdf', [VenteController::class, 'recu'])->name('ventes.recu')->middleware('permission:caisse-voir');
            Route::get('facture.pdf', [VenteController::class, 'facture'])->name('ventes.facture')->middleware('permission:caisse-voir');
            Route::post('whatsapp', [VenteController::class, 'whatsapp'])->name('ventes.whatsapp')->middleware('permission:caisse-voir');
            Route::post('email', [VenteController::class, 'email'])->name('ventes.email')->middleware('permission:caisse-voir');
            Route::post('retour', [VenteController::class, 'retour'])->name('ventes.retour')->middleware('permission:caisse-retour');
        });

        // Sessions et rapports Z
        Route::get('sessions', [SessionController::class, 'index'])->name('sessions.index')->middleware('permission:caisse-rapports');
        Route::get('sessions/export', [SessionController::class, 'export'])->name('sessions.export')->middleware('permission:caisse-rapports');
        Route::get('sessions/{session}', [SessionController::class, 'show'])->name('sessions.show')->where('session', '[0-9]+')->middleware('permission:caisse-rapports');
        Route::get('sessions/{session}/z.pdf', [SessionController::class, 'pdf'])->name('sessions.pdf')->where('session', '[0-9]+')->middleware('permission:caisse-rapports');
        Route::get('sessions/{session}/z.csv', [SessionController::class, 'csv'])->name('sessions.csv')->where('session', '[0-9]+')->middleware('permission:caisse-rapports');

        Route::get('mouvements', [MouvementController::class, 'index'])->name('mouvements.index')->middleware('permission:caisse-voir');

        // Paramètres et code PIN personnel
        Route::get('parametres', [ParametresController::class, 'edit'])->name('parametres.edit')->middleware('permission:caisse-parametres');
        Route::put('parametres', [ParametresController::class, 'update'])->name('parametres.update')->middleware('permission:caisse-parametres');
        Route::post('pin', [ParametresController::class, 'definirPin'])->name('pin.definir')->middleware('permission:caisse-vendre');
    });
});
