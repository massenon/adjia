<?php

use App\Http\Controllers\Admin\Facturation\ActionController;
use App\Http\Controllers\Admin\Facturation\CreationController;
use App\Http\Controllers\Admin\Facturation\DashboardController;
use App\Http\Controllers\Admin\Facturation\DocumentController;
use App\Http\Controllers\Admin\Facturation\PaiementController;
use App\Http\Controllers\Admin\Facturation\ParametresController;
use App\Http\Controllers\Admin\Facturation\RechercheController;
use Illuminate\Support\Facades\Route;

/*
| Module Facturation (devis, factures, avoirs, paiements). Chaque route porte une permission spatie
| (database/seeders/FacturationPermissionsSeeder.php) ; DocumentPolicy contrôle en plus l'état du document.
*/
Route::prefix('admin/facturation')->middleware(['auth', 'is_admin', 'admin.locale'])->as('admin.facturation.')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard')->middleware('permission:facturation-dashboard');

    Route::get('parametres', [ParametresController::class, 'edit'])->name('parametres.edit')->middleware('permission:facturation-settings');
    Route::put('parametres', [ParametresController::class, 'update'])->name('parametres.update')->middleware('permission:facturation-settings');

    // Recherches pour les listes déroulantes de l'éditeur.
    Route::get('recherche/clients', [RechercheController::class, 'clients'])->name('recherche.clients')
        ->middleware('permission:facturation-create|facturation-edit');
    Route::get('recherche/produits', [RechercheController::class, 'produits'])->name('recherche.produits')
        ->middleware('permission:facturation-create|facturation-edit');

    // Listes, création, export : {segment} = devis | factures | avoirs.
    Route::get('documents/{segment}', [DocumentController::class, 'index'])->name('documents.index')
        ->where('segment', 'devis|factures|avoirs')->middleware('permission:facturation-list');
    Route::get('documents/{segment}/export', [DocumentController::class, 'export'])->name('documents.export')
        ->where('segment', 'devis|factures|avoirs')->middleware('permission:facturation-export');
    Route::get('documents/{segment}/nouveau', [DocumentController::class, 'create'])->name('documents.create')
        ->where('segment', 'devis|factures')->middleware('permission:facturation-create');
    Route::post('documents/{segment}', [DocumentController::class, 'store'])->name('documents.store')
        ->where('segment', 'devis|factures')->middleware('permission:facturation-create');

    // Création pré-remplie (copies figées des sources).
    Route::post('depuis/demande/{demande}', [CreationController::class, 'depuisDemande'])->name('depuis.demande')->middleware('permission:facturation-create');
    Route::post('depuis/opportunite/{opportunite}', [CreationController::class, 'depuisOpportunite'])->name('depuis.opportunite')->middleware('permission:facturation-create');
    Route::post('depuis/produit/{product}', [CreationController::class, 'depuisProduit'])->name('depuis.produit')->middleware('permission:facturation-create');
    Route::post('depuis/commande/{order}', [CreationController::class, 'depuisCommande'])->name('depuis.commande')->middleware('permission:facturation-create');

    // Un document.
    Route::prefix('documents/{document}')->where(['document' => '[0-9]+'])->group(function () {
        Route::get('/', [DocumentController::class, 'show'])->name('documents.show')->middleware('permission:facturation-list');
        Route::get('modifier', [DocumentController::class, 'edit'])->name('documents.edit')->middleware('permission:facturation-edit');
        Route::put('/', [DocumentController::class, 'update'])->name('documents.update')->middleware('permission:facturation-edit');
        Route::delete('/', [DocumentController::class, 'destroy'])->name('documents.destroy')->middleware('permission:facturation-delete');
        Route::get('pdf', [DocumentController::class, 'pdf'])->name('documents.pdf')->middleware('permission:facturation-list');
        Route::post('dupliquer', [ActionController::class, 'dupliquer'])->name('documents.dupliquer')->middleware('permission:facturation-create');
        Route::post('emettre', [ActionController::class, 'emettre'])->name('documents.emettre')->middleware('permission:facturation-issue');
        Route::post('decision/{decision}', [ActionController::class, 'decision'])->name('documents.decision')
            ->where('decision', 'accepte|refuse|expire')->middleware('permission:facturation-issue');
        Route::post('convertir', [ActionController::class, 'convertir'])->name('documents.convertir')->middleware('permission:facturation-create');
        Route::post('avoir', [ActionController::class, 'avoir'])->name('documents.avoir')->middleware('permission:facturation-avoir');
        Route::post('envoyer', [ActionController::class, 'envoyer'])->name('documents.envoyer')->middleware('permission:facturation-issue');
        Route::post('relancer/{canal}', [ActionController::class, 'relancer'])->name('documents.relancer')
            ->where('canal', 'whatsapp|appel|email')->middleware('permission:facturation-issue');
        Route::post('paiements', [PaiementController::class, 'store'])->name('paiements.store')->middleware('permission:facturation-payment');
        Route::delete('paiements/{paiement}', [PaiementController::class, 'destroy'])->name('paiements.destroy')
            ->whereNumber('paiement')->middleware('permission:facturation-payment');
    });
});
