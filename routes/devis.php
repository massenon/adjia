<?php

use App\Http\Controllers\Frontend\QuoteController;
use Illuminate\Support\Facades\Route;

/* Demande de devis par la modale du site (voir docs/DEVIS.md) : groupe « web », chargé par RouteServiceProvider. */
Route::post('devis', [QuoteController::class, 'store'])->middleware('throttle:6,1')->name('devis.store');
