<?php

use App\Http\Controllers\Frontend\RealisationController;
use Illuminate\Support\Facades\Route;

/* Page « Nos réalisations » (voir docs/REALISATIONS.md) : groupe « web », chargé par RouteServiceProvider. */
Route::group(['middleware' => ['is_user']], function () {
    Route::get('nos-realisations', [RealisationController::class, 'index'])->name('realisations.index');
});
