<?php

use App\Http\Controllers\Admin\Chat\ConversationController;
use App\Http\Controllers\Admin\Chat\KbController;
use App\Http\Controllers\Admin\Chat\RapportController;
use App\Http\Controllers\Admin\Chat\ReglagesController;
use Illuminate\Support\Facades\Route;

/*
| Administration de l'assistant de chat : base de connaissances, conversations, questions sans réponse, statistiques et
| paramètres. Chaque route est protégée par une permission spatie (database/seeders/ChatPermissionsSeeder.php).
*/
Route::prefix('admin/chat')->middleware(['auth', 'is_admin', 'admin.locale'])->as('admin.chat.')->group(function () {
    // Conversations
    Route::get('conversations', [ConversationController::class, 'index'])->name('conversations.index')->middleware('permission:chat-list');
    Route::get('conversations/{conversation}', [ConversationController::class, 'show'])->name('conversations.show')->middleware('permission:chat-list');
    Route::put('conversations/{conversation}', [ConversationController::class, 'update'])->name('conversations.update')->middleware('permission:chat-conversation-edit');
    Route::delete('conversations/{conversation}', [ConversationController::class, 'destroy'])->name('conversations.destroy')->middleware('permission:chat-conversation-delete');

    // Base de connaissances
    Route::get('base', [KbController::class, 'index'])->name('kb.index')->middleware('permission:chat-list');
    Route::get('base/export', [KbController::class, 'export'])->name('kb.export')->middleware('permission:chat-kb-export');
    Route::get('base/modele', [KbController::class, 'modele'])->name('kb.modele')->middleware('permission:chat-kb-import');
    Route::post('base/import', [KbController::class, 'import'])->name('kb.import')->middleware('permission:chat-kb-import');
    Route::post('base/tester', [KbController::class, 'tester'])->name('kb.tester')->middleware('permission:chat-list');
    Route::post('base', [KbController::class, 'store'])->name('kb.store')->middleware('permission:chat-kb-create');
    Route::put('base/{article}', [KbController::class, 'update'])->name('kb.update')->middleware('permission:chat-kb-edit');
    Route::post('base/{article}/dupliquer', [KbController::class, 'dupliquer'])->name('kb.dupliquer')->middleware('permission:chat-kb-create');
    Route::post('base/{article}/publication', [KbController::class, 'publication'])->name('kb.publication')->middleware('permission:chat-kb-edit');
    Route::post('base/{article}/relu', [KbController::class, 'relu'])->name('kb.relu')->middleware('permission:chat-kb-edit');
    Route::delete('base/{article}', [KbController::class, 'destroy'])->name('kb.destroy')->middleware('permission:chat-kb-delete');
    Route::post('categories', [KbController::class, 'categorieStore'])->name('categories.store')->middleware('permission:chat-kb-create');
    Route::delete('categories/{categorie}', [KbController::class, 'categorieDestroy'])->name('categories.destroy')->middleware('permission:chat-kb-delete');

    // Rapports
    Route::get('questions', [RapportController::class, 'questions'])->name('questions')->middleware('permission:chat-list');
    Route::get('statistiques', [RapportController::class, 'statistiques'])->name('stats')->middleware('permission:chat-list');

    // Paramètres
    Route::get('parametres', [ReglagesController::class, 'edit'])->name('settings.edit')->middleware('permission:chat-settings');
    Route::put('parametres', [ReglagesController::class, 'update'])->name('settings.update')->middleware('permission:chat-settings');
    Route::post('parametres/purge', [ReglagesController::class, 'purger'])->name('settings.purge')->middleware('permission:chat-settings');
});
