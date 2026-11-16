<?php

use App\Http\Controllers\Frontend\ChatController;
use Illuminate\Support\Facades\Route;

/*
| Assistant de chat du site (voir docs/CHAT.md). Groupe « web » chargé par RouteServiceProvider.
| Chaque route exige l'identifiant signé de la conversation (cid), sauf « message » qui en crée une au premier échange.
*/
Route::prefix('assistant')->as('chat.')->group(function () {
    Route::post('conversation', [ChatController::class, 'ouvrir'])->middleware('throttle:10,1')->name('ouvrir');
    Route::post('message', [ChatController::class, 'message'])->middleware('throttle:40,1')->name('message');
    Route::post('historique', [ChatController::class, 'historique'])->middleware('throttle:30,1')->name('historique');
    Route::post('vote', [ChatController::class, 'vote'])->middleware('throttle:60,1')->name('vote');
    Route::post('suivi', [ChatController::class, 'suivi'])->middleware('throttle:10,1')->name('suivi');
    Route::post('rappel', [ChatController::class, 'rappel'])->middleware('throttle:6,1')->name('rappel');
    Route::post('whatsapp', [ChatController::class, 'whatsapp'])->middleware('throttle:20,1')->name('whatsapp');
    Route::post('effacer', [ChatController::class, 'effacer'])->middleware('throttle:20,1')->name('effacer');
});
