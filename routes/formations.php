<?php

use App\Http\Controllers\Frontend\FormationController;
use App\Http\Controllers\Frontend\FormationInscriptionController;
use Illuminate\Support\Facades\Route;

Route::group(['middleware' => ['is_user']], function () {
    Route::get('formations', [FormationController::class, 'index'])->name('formations.index');
    Route::get('formations/{slug}', [FormationController::class, 'show'])->name('formations.show');
    Route::post('formations/{formation:slug}/inscription', [FormationInscriptionController::class, 'store'])
        ->middleware('throttle:5,1')->name('formations.inscription');
});
