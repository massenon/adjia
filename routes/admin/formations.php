<?php

use App\Http\Controllers\Admin\FormationController;
use Illuminate\Support\Facades\Route;

/*
| Formations : CRUD complet. Mêmes permissions que le reste du contenu (cms-list, cms-create, cms-edit, cms-delete),
| déjà attribuées au rôle Super Admin.
*/
Route::prefix('admin/formations')->middleware(['auth', 'is_admin', 'admin.locale'])->as('admin.formations.')->group(function () {
    Route::get('/', [FormationController::class, 'index'])->name('index')->middleware('permission:cms-list');
    Route::get('creer', [FormationController::class, 'create'])->name('create')->middleware('permission:cms-create');
    Route::post('/', [FormationController::class, 'store'])->name('store')->middleware(['permission:cms-create', 'isDemo']);
    Route::get('{formation}/modifier', [FormationController::class, 'edit'])->name('edit')->middleware('permission:cms-edit');
    Route::put('{formation}', [FormationController::class, 'update'])->name('update')->middleware(['permission:cms-edit', 'isDemo']);
    Route::delete('{formation}', [FormationController::class, 'destroy'])->name('destroy')->middleware(['permission:cms-delete', 'isDemo']);
    Route::post('{formation}/publication', [FormationController::class, 'toggle'])->name('toggle')->middleware(['permission:cms-edit', 'isDemo']);
    Route::post('{formation}/ordre/{sens}', [FormationController::class, 'ordre'])->name('ordre')->middleware(['permission:cms-edit', 'isDemo']);
    Route::post('{formation}/dupliquer', [FormationController::class, 'dupliquer'])->name('dupliquer')->middleware(['permission:cms-create', 'isDemo']);
});
