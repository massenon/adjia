<?php

use App\Http\Controllers\Frontend\FacturationPublicController;
use Illuminate\Support\Facades\Route;

/*
| Lien client signé et à durée limitée : consultation, PDF, acceptation d'un devis. Aucune authentification :
| l'accès est protégé par la signature de l'URL (voir App\Services\Facturation\LienClient).
*/
Route::prefix('document/{jeton}')->middleware(['signed', 'throttle:60,1'])->as('facturation.public.')->group(function () {
    Route::get('/', [FacturationPublicController::class, 'show'])->name('show');
    Route::get('pdf', [FacturationPublicController::class, 'pdf'])->name('pdf');
    Route::post('accepter', [FacturationPublicController::class, 'accepter'])->name('accepter');
});
