<?php

use App\Http\Controllers\Frontend\OrderPaymentController;
use App\Http\Controllers\Frontend\PaymentWebhookController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Paiements FedaPay et KKiaPay (groupe « web », chargé par RouteServiceProvider)
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'throttle:30,1'])->prefix('paiement')->group(function () {
    Route::get('fedapay/retour/{order:Order_Number}', [OrderPaymentController::class, 'fedapayReturn'])->name('payments.fedapay.return');
    Route::get('kkiapay/{order:Order_Number}', [OrderPaymentController::class, 'kkiapayPage'])->name('payments.kkiapay.pay');
    Route::post('kkiapay/verification/{order:Order_Number}', [OrderPaymentController::class, 'kkiapayVerify'])->name('payments.kkiapay.verify');
});

Route::middleware('throttle:60,1')->prefix('webhooks')->group(function () {
    Route::post('fedapay', [PaymentWebhookController::class, 'fedapay'])->name('payments.webhook.fedapay');
    Route::post('kkiapay', [PaymentWebhookController::class, 'kkiapay'])->name('payments.webhook.kkiapay');
});
