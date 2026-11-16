<?php

use App\Http\Controllers\Admin\EmailPreviewController;
use App\Http\Controllers\Admin\ReviewController;
use App\Http\Controllers\Frontend\AbandonedCartController;
use App\Http\Controllers\Frontend\EmailUnsubscribeController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| E-mails : relance de panier, désinscription, aperçu admin, modération des avis (groupe « web », chargé par RouteServiceProvider)
|--------------------------------------------------------------------------
*/

Route::post('commande/rappel-panier', [AbandonedCartController::class, 'capture'])
    ->middleware('throttle:20,1')->name('emails.cart.capture');
Route::get('panier/reprendre/{token}', [AbandonedCartController::class, 'resume'])
    ->where('token', '[A-Za-z0-9]{40}')->middleware('throttle:30,1')->name('emails.cart.resume');

Route::middleware(['signed', 'throttle:30,1'])->prefix('emails/desinscription')->group(function () {
    Route::get('/', [EmailUnsubscribeController::class, 'show'])->name('emails.unsubscribe');
    Route::post('/', [EmailUnsubscribeController::class, 'confirm'])->name('emails.unsubscribe.confirm');
});

Route::prefix('admin/emails')->middleware(['auth', 'is_admin', 'admin.locale'])->as('admin.emails.')->group(function () {
    Route::get('apercu', [EmailPreviewController::class, 'index'])->name('preview');
    Route::get('apercu/{type}', [EmailPreviewController::class, 'show'])->name('preview.show');
});

// Modération des avis clients (voir docs/AVIS.md)
Route::prefix('admin/avis')->middleware(['auth', 'is_admin', 'admin.locale'])->as('admin.reviews.')->group(function () {
    Route::get('/', [ReviewController::class, 'index'])->name('index');
    Route::post('{review}/valider', [ReviewController::class, 'approve'])->name('approve');
    Route::post('{review}/rejeter', [ReviewController::class, 'reject'])->name('reject');
});
