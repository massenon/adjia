<?php

use App\Http\Controllers\Admin\DevisController;
use Illuminate\Support\Facades\Route;

/* Demandes de devis reçues par le site : liste et téléchargement des pièces jointes (permission crm-list). */
Route::prefix('admin/devis')->middleware(['auth', 'is_admin', 'admin.locale', 'permission:crm-list'])->as('admin.devis.')->group(function () {
    Route::get('/', [DevisController::class, 'index'])->name('index');
    Route::get('{demande}/fichier', [DevisController::class, 'fichier'])->name('fichier');
});
