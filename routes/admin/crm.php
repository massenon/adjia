<?php

use App\Http\Controllers\Admin\Crm\ClientController;
use App\Http\Controllers\Admin\Crm\DashboardController;
use App\Http\Controllers\Admin\Crm\OpportuniteController;
use App\Http\Controllers\Admin\Crm\RelanceController;
use Illuminate\Support\Facades\Route;

/*
| Module CRM (clients, opportunités, relances). Chaque route est protégée par une permission spatie
| (voir database/seeders/CrmPermissionsSeeder.php).
*/
Route::prefix('admin/crm')->middleware(['auth', 'is_admin', 'admin.locale'])->as('admin.crm.')->group(function () {
    Route::get('tableau-de-bord', [DashboardController::class, 'index'])
        ->name('dashboard')->middleware('permission:crm-dashboard');

    // Clients
    Route::get('clients', [ClientController::class, 'index'])->name('clients.index')->middleware('permission:crm-client-list');
    Route::get('clients/recherche', [ClientController::class, 'recherche'])->name('clients.recherche')
        ->middleware('permission:crm-client-list|crm-opportunite-create|crm-opportunite-edit|crm-relance-create');
    Route::get('clients/export', [ClientController::class, 'export'])->name('clients.export')->middleware('permission:crm-client-export');
    Route::get('clients/import/modele', [ClientController::class, 'modeleImport'])->name('clients.import.modele')->middleware('permission:crm-client-import');
    Route::post('clients/import', [ClientController::class, 'import'])->name('clients.import')->middleware('permission:crm-client-import');
    Route::post('clients', [ClientController::class, 'store'])->name('clients.store')->middleware('permission:crm-client-create');
    Route::get('clients/{client}', [ClientController::class, 'show'])->name('clients.show')->middleware('permission:crm-client-list');
    Route::put('clients/{client}', [ClientController::class, 'update'])->name('clients.update')->middleware('permission:crm-client-edit');
    Route::delete('clients/{client}', [ClientController::class, 'destroy'])->name('clients.destroy')->middleware('permission:crm-client-delete');
    Route::post('clients/{client}/interactions', [ClientController::class, 'storeInteraction'])->name('clients.interactions.store')->middleware('permission:crm-client-edit');

    // Opportunités
    Route::get('opportunites', [OpportuniteController::class, 'index'])->name('opportunites.index')->middleware('permission:crm-opportunite-list');
    Route::post('opportunites', [OpportuniteController::class, 'store'])->name('opportunites.store')->middleware('permission:crm-opportunite-create');
    Route::put('opportunites/{opportunite}', [OpportuniteController::class, 'update'])->name('opportunites.update')->middleware('permission:crm-opportunite-edit');
    Route::patch('opportunites/{opportunite}/etape', [OpportuniteController::class, 'etape'])->name('opportunites.etape')->middleware('permission:crm-opportunite-edit');
    Route::delete('opportunites/{opportunite}', [OpportuniteController::class, 'destroy'])->name('opportunites.destroy')->middleware('permission:crm-opportunite-delete');

    // Relances
    Route::get('relances', [RelanceController::class, 'index'])->name('relances.index')->middleware('permission:crm-relance-list');
    Route::post('relances', [RelanceController::class, 'store'])->name('relances.store')->middleware('permission:crm-relance-create');
    Route::post('relances/{relance}/fait', [RelanceController::class, 'fait'])->name('relances.fait')->middleware('permission:crm-relance-edit');
    Route::post('relances/{relance}/annuler', [RelanceController::class, 'annuler'])->name('relances.annuler')->middleware('permission:crm-relance-edit');
    Route::delete('relances/{relance}', [RelanceController::class, 'destroy'])->name('relances.destroy')->middleware('permission:crm-relance-delete');
});
