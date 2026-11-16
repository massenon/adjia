<?php

use App\Http\Controllers\Admin\Compta\DashboardController;
use App\Http\Controllers\Admin\Compta\DepenseController;
use App\Http\Controllers\Admin\Compta\EcritureController;
use App\Http\Controllers\Admin\Compta\ExerciceController;
use App\Http\Controllers\Admin\Compta\LettrageController;
use App\Http\Controllers\Admin\Compta\ParametresController;
use App\Http\Controllers\Admin\Compta\PlanController;
use App\Http\Controllers\Admin\Compta\RapportController;
use App\Http\Controllers\Admin\Compta\RapprochementController;
use App\Http\Controllers\Admin\Compta\RechercheController;
use Illuminate\Support\Facades\Route;

/*
| Module Comptabilité (plan SYSCOHADA). Chaque route porte une permission spatie (database/seeders/ComptaPermissionsSeeder.php) ;
| EcriturePolicy contrôle en plus l'état de l'écriture (un brouillon se modifie, une écriture validée ne s'extourne qu'une fois).
*/
Route::prefix('admin/comptabilite')->middleware(['auth', 'is_admin', 'admin.locale'])->as('admin.compta.')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard')->middleware('permission:compta-voir');

    // Plan comptable
    Route::get('plan', [PlanController::class, 'index'])->name('plan.index')->middleware('permission:compta-voir');
    Route::post('plan', [PlanController::class, 'store'])->name('plan.store')->middleware('permission:compta-parametrer');
    Route::post('plan/{compte}/activation', [PlanController::class, 'activation'])->name('plan.activation')->whereNumber('compte')->middleware('permission:compta-parametrer');

    // Écritures
    Route::get('ecritures', [EcritureController::class, 'index'])->name('ecritures.index')->middleware('permission:compta-voir');
    Route::get('ecritures/nouvelle', [EcritureController::class, 'create'])->name('ecritures.create')->middleware('permission:compta-saisir');
    Route::post('ecritures', [EcritureController::class, 'store'])->name('ecritures.store')->middleware('permission:compta-saisir');
    Route::post('ecritures/valider-en-masse', [EcritureController::class, 'validerEnMasse'])->name('ecritures.valider_masse')->middleware('permission:compta-valider');
    Route::prefix('ecritures/{ecriture}')->where(['ecriture' => '[0-9]+'])->group(function () {
        Route::get('/', [EcritureController::class, 'show'])->name('ecritures.show')->middleware('permission:compta-voir');
        Route::get('modifier', [EcritureController::class, 'edit'])->name('ecritures.edit')->middleware('permission:compta-saisir');
        Route::put('/', [EcritureController::class, 'update'])->name('ecritures.update')->middleware('permission:compta-saisir');
        Route::delete('/', [EcritureController::class, 'destroy'])->name('ecritures.destroy')->middleware('permission:compta-saisir');
        Route::post('valider', [EcritureController::class, 'valider'])->name('ecritures.valider')->middleware('permission:compta-valider');
        Route::post('extourner', [EcritureController::class, 'extourner'])->name('ecritures.extourner')->middleware('permission:compta-valider');
    });

    // Lettrage
    Route::get('lettrage', [LettrageController::class, 'index'])->name('lettrage.index')->middleware('permission:compta-voir');
    Route::post('lettrage', [LettrageController::class, 'store'])->name('lettrage.store')->middleware('permission:compta-saisir');
    Route::delete('lettrage/{lettrage}', [LettrageController::class, 'destroy'])->name('lettrage.destroy')->whereNumber('lettrage')->middleware('permission:compta-saisir');

    // Rapprochement bancaire
    Route::get('rapprochements', [RapprochementController::class, 'index'])->name('rapprochements.index')->middleware('permission:compta-voir');
    Route::post('rapprochements', [RapprochementController::class, 'store'])->name('rapprochements.store')->middleware('permission:compta-saisir');
    Route::get('rapprochements/modele', [RapprochementController::class, 'modele'])->name('rapprochements.modele')->middleware('permission:compta-voir');
    Route::prefix('rapprochements/{rapprochement}')->where(['rapprochement' => '[0-9]+'])->group(function () {
        Route::get('/', [RapprochementController::class, 'show'])->name('rapprochements.show')->middleware('permission:compta-voir');
        Route::post('import', [RapprochementController::class, 'import'])->name('rapprochements.import')->middleware('permission:compta-saisir');
        Route::post('pointer', [RapprochementController::class, 'pointer'])->name('rapprochements.pointer')->middleware('permission:compta-saisir');
        Route::post('depointer', [RapprochementController::class, 'depointer'])->name('rapprochements.depointer')->middleware('permission:compta-saisir');
        Route::post('auto', [RapprochementController::class, 'auto'])->name('rapprochements.auto')->middleware('permission:compta-saisir');
        Route::post('valider', [RapprochementController::class, 'valider'])->name('rapprochements.valider')->middleware('permission:compta-valider');
    });

    // Dépenses et règlements fournisseurs
    Route::get('depenses', [DepenseController::class, 'index'])->name('depenses.index')->middleware('permission:compta-voir');
    Route::post('depenses', [DepenseController::class, 'store'])->name('depenses.store')->middleware('permission:compta-saisir');
    Route::get('depenses/{depense}/justificatif', [DepenseController::class, 'justificatif'])->name('depenses.justificatif')->whereNumber('depense')->middleware('permission:compta-voir');
    Route::post('reglements-fournisseurs', [DepenseController::class, 'reglement'])->name('reglements.store')->middleware('permission:compta-saisir');

    // Exercices, périodes, clôture
    Route::get('exercices', [ExerciceController::class, 'index'])->name('exercices.index')->middleware('permission:compta-voir');
    Route::post('exercices', [ExerciceController::class, 'store'])->name('exercices.store')->middleware('permission:compta-cloturer');
    Route::post('exercices/{exercice}/cloturer', [ExerciceController::class, 'cloturer'])->name('exercices.cloturer')->whereNumber('exercice')->middleware('permission:compta-cloturer');
    Route::post('periodes/{periode}/verrou', [ExerciceController::class, 'verrou'])->name('periodes.verrou')->whereNumber('periode')->middleware('permission:compta-cloturer');

    // États et exports
    Route::get('rapports', [RapportController::class, 'index'])->name('rapports.index')->middleware('permission:compta-voir');
    Route::get('rapports/fec', [RapportController::class, 'fec'])->name('rapports.fec')->middleware('permission:compta-exporter');
    Route::get('rapports/{type}', [RapportController::class, 'show'])->name('rapports.show')->where('type', '[a-z-]+')->middleware('permission:compta-voir');
    Route::get('rapports/{type}/export/{format}', [RapportController::class, 'export'])->name('rapports.export')->where('type', '[a-z-]+')->where('format', 'csv|pdf')->middleware('permission:compta-exporter');

    // Paramètres
    Route::get('parametres', [ParametresController::class, 'edit'])->name('parametres.edit')->middleware('permission:compta-parametrer');
    Route::put('parametres', [ParametresController::class, 'update'])->name('parametres.update')->middleware('permission:compta-parametrer');

    // Recherches JSON (listes de la saisie)
    Route::get('recherche/comptes', [RechercheController::class, 'comptes'])->name('recherche.comptes')->middleware('permission:compta-voir');
    Route::get('recherche/tiers', [RechercheController::class, 'tiers'])->name('recherche.tiers')->middleware('permission:compta-voir');
});
