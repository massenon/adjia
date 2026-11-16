<?php

use App\Http\Controllers\Admin\Stock\ArticleController;
use App\Http\Controllers\Admin\Stock\ArticleImportController;
use App\Http\Controllers\Admin\Stock\BonCommandeActionController;
use App\Http\Controllers\Admin\Stock\BonCommandeController;
use App\Http\Controllers\Admin\Stock\DashboardController;
use App\Http\Controllers\Admin\Stock\FournisseurController;
use App\Http\Controllers\Admin\Stock\FournisseurPrixController;
use App\Http\Controllers\Admin\Stock\InventaireController;
use App\Http\Controllers\Admin\Stock\MouvementController;
use App\Http\Controllers\Admin\Stock\NomenclatureController;
use App\Http\Controllers\Admin\Stock\OrdreFabricationController;
use App\Http\Controllers\Admin\Stock\RechercheController;
use App\Http\Controllers\Admin\Stock\ReapproController;
use App\Http\Controllers\Admin\Stock\ReglagesController;
use Illuminate\Support\Facades\Route;

/*
| Modules Stock et Achats. Chaque route porte une permission spatie (database/seeders/StockPermissionsSeeder.php) ;
| les politiques (BonCommandePolicy, InventairePolicy, OrdreFabricationPolicy, ArticlePolicy) contrôlent en plus l'état de l'objet.
*/
Route::prefix('admin/stock')->middleware(['auth', 'is_admin', 'admin.locale'])->as('admin.stock.')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard')->middleware('permission:stock-dashboard');

    // Articles
    Route::get('articles', [ArticleController::class, 'index'])->name('articles.index')->middleware('permission:stock-list');
    Route::get('articles/export', [ArticleController::class, 'export'])->name('articles.export')->middleware('permission:stock-export');
    Route::get('articles/import', [ArticleImportController::class, 'create'])->name('articles.import')->middleware('permission:stock-import');
    Route::post('articles/import', [ArticleImportController::class, 'store'])->name('articles.import.store')->middleware('permission:stock-import');
    Route::get('articles/modele-import', [ArticleImportController::class, 'modele'])->name('articles.modele')->middleware('permission:stock-import');
    Route::get('articles/nouveau', [ArticleController::class, 'create'])->name('articles.create')->middleware('permission:stock-create');
    Route::post('articles', [ArticleController::class, 'store'])->name('articles.store')->middleware('permission:stock-create');
    Route::get('articles/{article}', [ArticleController::class, 'show'])->name('articles.show')->whereNumber('article')->middleware('permission:stock-list');
    Route::get('articles/{article}/modifier', [ArticleController::class, 'edit'])->name('articles.edit')->whereNumber('article')->middleware('permission:stock-edit');
    Route::put('articles/{article}', [ArticleController::class, 'update'])->name('articles.update')->whereNumber('article')->middleware('permission:stock-edit');
    Route::put('articles/{article}/seuils', [ArticleController::class, 'seuils'])->name('articles.seuils')->whereNumber('article')->middleware('permission:stock-edit');
    Route::delete('articles/{article}', [ArticleController::class, 'destroy'])->name('articles.destroy')->whereNumber('article')->middleware('permission:stock-delete');

    // Journal et mouvements manuels
    Route::get('mouvements', [MouvementController::class, 'index'])->name('mouvements.index')->middleware('permission:stock-list');
    Route::post('mouvements', [MouvementController::class, 'store'])->name('mouvements.store')->middleware('permission:stock-movement');

    // Inventaires
    Route::get('inventaires', [InventaireController::class, 'index'])->name('inventaires.index')->middleware('permission:stock-inventory');
    Route::post('inventaires', [InventaireController::class, 'store'])->name('inventaires.store')->middleware('permission:stock-inventory');
    Route::get('inventaires/{inventaire}', [InventaireController::class, 'show'])->name('inventaires.show')->whereNumber('inventaire')->middleware('permission:stock-inventory');
    Route::put('inventaires/{inventaire}', [InventaireController::class, 'saisir'])->name('inventaires.saisir')->whereNumber('inventaire')->middleware('permission:stock-inventory');
    Route::post('inventaires/{inventaire}/valider', [InventaireController::class, 'valider'])->name('inventaires.valider')->whereNumber('inventaire')->middleware('permission:stock-inventory');
    Route::post('inventaires/{inventaire}/annuler', [InventaireController::class, 'annuler'])->name('inventaires.annuler')->whereNumber('inventaire')->middleware('permission:stock-inventory');

    // Nomenclatures et ordres de fabrication
    Route::get('nomenclatures', [NomenclatureController::class, 'index'])->name('nomenclatures.index')->middleware('permission:stock-bom');
    Route::get('nomenclatures/nouvelle', [NomenclatureController::class, 'create'])->name('nomenclatures.create')->middleware('permission:stock-bom');
    Route::post('nomenclatures', [NomenclatureController::class, 'store'])->name('nomenclatures.store')->middleware('permission:stock-bom');
    Route::get('nomenclatures/{nomenclature}/modifier', [NomenclatureController::class, 'edit'])->name('nomenclatures.edit')->whereNumber('nomenclature')->middleware('permission:stock-bom');
    Route::put('nomenclatures/{nomenclature}', [NomenclatureController::class, 'update'])->name('nomenclatures.update')->whereNumber('nomenclature')->middleware('permission:stock-bom');
    Route::delete('nomenclatures/{nomenclature}', [NomenclatureController::class, 'destroy'])->name('nomenclatures.destroy')->whereNumber('nomenclature')->middleware('permission:stock-bom');

    Route::get('ordres', [OrdreFabricationController::class, 'index'])->name('ordres.index')->middleware('permission:stock-manufacturing');
    Route::get('ordres/nouveau', [OrdreFabricationController::class, 'create'])->name('ordres.create')->middleware('permission:stock-manufacturing');
    Route::post('ordres', [OrdreFabricationController::class, 'store'])->name('ordres.store')->middleware('permission:stock-manufacturing');
    Route::get('ordres/{ordre}', [OrdreFabricationController::class, 'show'])->name('ordres.show')->whereNumber('ordre')->middleware('permission:stock-manufacturing');
    Route::post('ordres/{ordre}/valider', [OrdreFabricationController::class, 'valider'])->name('ordres.valider')->whereNumber('ordre')->middleware('permission:stock-manufacturing');
    Route::post('ordres/{ordre}/annuler', [OrdreFabricationController::class, 'annuler'])->name('ordres.annuler')->whereNumber('ordre')->middleware('permission:stock-manufacturing');

    // Fournisseurs et prix d'achat
    Route::get('fournisseurs', [FournisseurController::class, 'index'])->name('fournisseurs.index')->middleware('permission:achats-list');
    Route::get('fournisseurs/nouveau', [FournisseurController::class, 'create'])->name('fournisseurs.create')->middleware('permission:achats-create');
    Route::post('fournisseurs', [FournisseurController::class, 'store'])->name('fournisseurs.store')->middleware('permission:achats-create');
    Route::get('fournisseurs/{fournisseur}', [FournisseurController::class, 'show'])->name('fournisseurs.show')->whereNumber('fournisseur')->middleware('permission:achats-list');
    Route::get('fournisseurs/{fournisseur}/modifier', [FournisseurController::class, 'edit'])->name('fournisseurs.edit')->whereNumber('fournisseur')->middleware('permission:achats-edit');
    Route::put('fournisseurs/{fournisseur}', [FournisseurController::class, 'update'])->name('fournisseurs.update')->whereNumber('fournisseur')->middleware('permission:achats-edit');
    Route::delete('fournisseurs/{fournisseur}', [FournisseurController::class, 'destroy'])->name('fournisseurs.destroy')->whereNumber('fournisseur')->middleware('permission:achats-delete');
    Route::post('prix', [FournisseurPrixController::class, 'store'])->name('prix.store')->middleware('permission:achats-edit');
    Route::delete('prix/{prix}', [FournisseurPrixController::class, 'destroy'])->name('prix.destroy')->whereNumber('prix')->middleware('permission:achats-edit');

    // Bons de commande fournisseur
    Route::get('bons', [BonCommandeController::class, 'index'])->name('bons.index')->middleware('permission:achats-list');
    Route::get('bons/nouveau', [BonCommandeController::class, 'create'])->name('bons.create')->middleware('permission:achats-create');
    Route::post('bons', [BonCommandeController::class, 'store'])->name('bons.store')->middleware('permission:achats-create');
    Route::get('bons/{bon}', [BonCommandeController::class, 'show'])->name('bons.show')->whereNumber('bon')->middleware('permission:achats-list');
    Route::get('bons/{bon}/modifier', [BonCommandeController::class, 'edit'])->name('bons.edit')->whereNumber('bon')->middleware('permission:achats-edit');
    Route::put('bons/{bon}', [BonCommandeController::class, 'update'])->name('bons.update')->whereNumber('bon')->middleware('permission:achats-edit');
    Route::delete('bons/{bon}', [BonCommandeController::class, 'destroy'])->name('bons.destroy')->whereNumber('bon')->middleware('permission:achats-delete');
    Route::get('bons/{bon}/pdf', [BonCommandeActionController::class, 'pdf'])->name('bons.pdf')->whereNumber('bon')->middleware('permission:achats-list');
    Route::post('bons/{bon}/emettre', [BonCommandeActionController::class, 'emettre'])->name('bons.emettre')->whereNumber('bon')->middleware('permission:achats-send');
    Route::post('bons/{bon}/envoyer', [BonCommandeActionController::class, 'envoyer'])->name('bons.envoyer')->whereNumber('bon')->middleware('permission:achats-send');
    Route::post('bons/{bon}/annuler', [BonCommandeActionController::class, 'annuler'])->name('bons.annuler')->whereNumber('bon')->middleware('permission:achats-edit');
    Route::post('bons/{bon}/recevoir', [BonCommandeActionController::class, 'recevoir'])->name('bons.recevoir')->whereNumber('bon')->middleware('permission:achats-receive');

    // Réapprovisionnement
    Route::get('reappro', [ReapproController::class, 'index'])->name('reappro.index')->middleware('permission:achats-reorder');
    Route::post('reappro', [ReapproController::class, 'store'])->name('reappro.store')->middleware('permission:achats-reorder');

    // Réglages et référentiels
    Route::get('reglages', [ReglagesController::class, 'edit'])->name('reglages.edit')->middleware('permission:stock-settings');
    Route::put('reglages', [ReglagesController::class, 'update'])->name('reglages.update')->middleware('permission:stock-settings');
    Route::post('reglages/categories', [ReglagesController::class, 'categorie'])->name('reglages.categories.store')->middleware('permission:stock-settings');
    Route::delete('reglages/categories/{categorie}', [ReglagesController::class, 'supprimerCategorie'])->name('reglages.categories.destroy')->whereNumber('categorie')->middleware('permission:stock-settings');
    Route::post('reglages/unites', [ReglagesController::class, 'unite'])->name('reglages.unites.store')->middleware('permission:stock-settings');
    Route::post('reglages/emplacements', [ReglagesController::class, 'emplacement'])->name('reglages.emplacements.store')->middleware('permission:stock-settings');
    Route::put('reglages/emplacements/{emplacement}', [ReglagesController::class, 'majEmplacement'])->name('reglages.emplacements.update')->whereNumber('emplacement')->middleware('permission:stock-settings');

    // Recherche JSON pour les listes déroulantes
    Route::get('recherche/articles', [RechercheController::class, 'articles'])->name('recherche.articles')->middleware('permission:stock-list|achats-list|stock-bom|stock-manufacturing|stock-movement');
});
