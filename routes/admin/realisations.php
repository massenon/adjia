<?php

use App\Http\Controllers\Admin\RealisationController;
use Illuminate\Support\Facades\Route;

/*
| Réalisations (photos, vidéos, témoignages vidéo) : CRUD complet. Mêmes permissions que le reste du contenu
| (cms-list, cms-create, cms-edit, cms-delete), déjà attribuées au rôle Super Admin.
*/
Route::prefix('admin/realisations')->middleware(['auth', 'is_admin', 'admin.locale'])->as('admin.realisations.')->group(function () {
    Route::get('/', [RealisationController::class, 'index'])->name('index')->middleware('permission:cms-list');
    Route::get('creer', [RealisationController::class, 'create'])->name('create')->middleware('permission:cms-create');
    Route::post('/', [RealisationController::class, 'store'])->name('store')->middleware(['permission:cms-create', 'isDemo']);
    Route::get('{realisation}/modifier', [RealisationController::class, 'edit'])->name('edit')->middleware('permission:cms-edit');
    Route::put('{realisation}', [RealisationController::class, 'update'])->name('update')->middleware(['permission:cms-edit', 'isDemo']);
    Route::delete('{realisation}', [RealisationController::class, 'destroy'])->name('destroy')->middleware(['permission:cms-delete', 'isDemo']);
    Route::post('{realisation}/publication', [RealisationController::class, 'toggle'])->name('toggle')->middleware(['permission:cms-edit', 'isDemo']);
    Route::post('{realisation}/ordre/{sens}', [RealisationController::class, 'ordre'])->name('ordre')->middleware(['permission:cms-edit', 'isDemo']);
});
