<?php

namespace Tests\Feature\Stock;

use App\Models\Stock\Article;
use App\Models\Stock\BonCommande;
use App\Models\Stock\Mouvement;
use App\Models\Stock\OrdreFabrication;
use App\Services\Stock\BomService;
use App\Services\Stock\PurchaseOrderService;
use Database\Seeders\StockDemoSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;

/** Parcours complets par l'interface : écrans, formulaires, réception d'un bon, réapprovisionnement, import et export. */
class StockScreensTest extends StockTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs($this->adminStock());
    }

    public function test_tous_les_ecrans_repondent_200_en_francais_avec_des_donnees(): void
    {
        $this->seed(StockDemoSeeder::class);
        $article = Article::where('reference', 'DEMO-ACR-3')->first();
        $fournisseur = \App\Models\Stock\Fournisseur::first();
        $service = app(PurchaseOrderService::class);
        $bon = $service->emettre($service->enregistrer(null, ['fournisseur_id' => $fournisseur->id, 'emplacement_id' => $this->atelier()->id], [['article_id' => $article->id, 'quantite' => '2', 'prix_unitaire' => 18000]], null));
        $inventaire = app(\App\Services\Stock\InventoryService::class)->ouvrir($this->atelier()->id, today()->toDateString(), null, null);
        $nomenclature = Article::where('reference', 'DEMO-TRO-01')->first()->nomenclature;
        $ordre = app(\App\Services\Stock\ManufacturingService::class)->creer(['article_id' => $nomenclature->article_id, 'emplacement_id' => $this->atelier()->id, 'quantite' => '2'], null);

        $ecrans = [
            route('admin.stock.dashboard'), route('admin.stock.articles.index'), route('admin.stock.articles.create'), route('admin.stock.articles.show', $article),
            route('admin.stock.articles.edit', $article), route('admin.stock.articles.import'), route('admin.stock.mouvements.index'),
            route('admin.stock.inventaires.index'), route('admin.stock.inventaires.show', $inventaire),
            route('admin.stock.nomenclatures.index'), route('admin.stock.nomenclatures.create'), route('admin.stock.nomenclatures.edit', $nomenclature),
            route('admin.stock.ordres.index'), route('admin.stock.ordres.create'), route('admin.stock.ordres.show', $ordre),
            route('admin.stock.fournisseurs.index'), route('admin.stock.fournisseurs.create'), route('admin.stock.fournisseurs.show', $fournisseur), route('admin.stock.fournisseurs.edit', $fournisseur),
            route('admin.stock.bons.index'), route('admin.stock.bons.create'), route('admin.stock.bons.show', $bon),
            route('admin.stock.reappro.index'), route('admin.stock.reglages.edit'),
        ];
        foreach ($ecrans as $url) {
            $reponse = $this->get($url);
            $this->assertSame(200, $reponse->status(), $url);
            $reponse->assertSee('<html lang="fr">', false);
            $reponse->assertSee('Achats &amp; stock', false);
        }
    }

    public function test_les_ecrans_vides_s_affichent_sans_erreur(): void
    {
        foreach (['dashboard', 'articles.index', 'mouvements.index', 'inventaires.index', 'nomenclatures.index', 'ordres.index', 'fournisseurs.index', 'bons.index', 'reappro.index', 'reglages.edit'] as $nom) {
            $this->get(route('admin.stock.' . $nom))->assertOk();
        }
    }

    public function test_creation_d_un_article_par_le_formulaire(): void
    {
        $reponse = $this->post(route('admin.stock.articles.store'), [
            'reference' => 'ACR-3', 'nom' => 'Plaque acrylique 3 mm', 'type' => 'matiere_premiere', 'unite_stock_id' => $this->unite()->id,
            'seuil_minimum' => '5', 'point_commande' => '8', 'quantite_cible' => '20', 'actif' => '1',
        ]);

        $article = Article::where('reference', 'ACR-3')->firstOrFail();
        $reponse->assertRedirect(route('admin.stock.articles.show', $article));
        $this->assertSame('5.000', (string) $article->seuil_minimum);
        $this->assertSame(0, $article->cmp);
        $this->assertTrue($article->actif);
    }

    public function test_la_reference_doit_etre_unique_et_les_erreurs_sont_en_francais(): void
    {
        $this->article(['reference' => 'DOUBLON']);

        $this->from(route('admin.stock.articles.create'))->post(route('admin.stock.articles.store'), ['reference' => 'DOUBLON', 'nom' => '', 'type' => 'matiere_premiere', 'unite_stock_id' => $this->unite()->id])
            ->assertRedirect(route('admin.stock.articles.create'))->assertSessionHasErrors(['reference', 'nom']);
        $this->assertSame('Cette référence existe déjà.', session('errors')->first('reference'));
    }

    public function test_le_suivi_des_ventes_exige_un_produit_lie(): void
    {
        $this->post(route('admin.stock.articles.store'), ['reference' => 'X1', 'nom' => 'X', 'type' => 'produit_fini', 'unite_stock_id' => $this->unite()->id, 'suivre_ventes' => '1']);

        $this->assertFalse(Article::where('reference', 'X1')->firstOrFail()->suivre_ventes);
    }

    public function test_mouvement_entree_sortie_transfert_et_ajustement_par_la_modale(): void
    {
        $article = $this->article();
        $base = ['article_id' => $article->id, 'emplacement_id' => $this->atelier()->id];

        $this->post(route('admin.stock.mouvements.store'), $base + ['operation' => 'entree', 'type' => 'entree_achat', 'quantite' => '10', 'cout' => '1000'])->assertSessionHasNoErrors();
        $this->post(route('admin.stock.mouvements.store'), $base + ['operation' => 'sortie', 'type' => 'sortie_fabrication', 'quantite' => '3'])->assertSessionHasNoErrors();
        $this->post(route('admin.stock.mouvements.store'), $base + ['operation' => 'transfert', 'emplacement_vers_id' => $this->magasin()->id, 'quantite' => '2'])->assertSessionHasNoErrors();
        $this->post(route('admin.stock.mouvements.store'), $base + ['operation' => 'ajustement', 'quantite' => '4', 'motif' => 'Comptage'])->assertSessionHasNoErrors();

        $this->assertSame('6.000', $this->total($article));   // 10 - 3 = 7 (atelier 5 + magasin 2), puis atelier ramené de 5 à 4 : 6
        $this->assertSame(5, Mouvement::where('article_id', $article->id)->count());
    }

    public function test_une_sortie_trop_grande_est_refusee_avec_un_message_clair(): void
    {
        $article = $this->articleEnStock('2');

        $this->from(route('admin.stock.articles.show', $article))->post(route('admin.stock.mouvements.store'), ['operation' => 'sortie', 'type' => 'perte_casse', 'article_id' => $article->id, 'emplacement_id' => $this->atelier()->id, 'quantite' => '5', 'motif' => 'Casse'])
            ->assertSessionHasErrors('quantite');
        $this->assertStringContainsString('Stock insuffisant', session('errors')->first('quantite'));
        $this->assertSame('2.000', $this->total($article));
    }

    public function test_un_ajustement_exige_un_motif(): void
    {
        $article = $this->articleEnStock('2');

        $this->post(route('admin.stock.mouvements.store'), ['operation' => 'ajustement', 'article_id' => $article->id, 'emplacement_id' => $this->atelier()->id, 'quantite' => '1'])->assertSessionHasErrors('motif');
    }

    public function test_parcours_bon_de_commande_creation_emission_reception_partielle(): void
    {
        $fournisseur = $this->fournisseur();
        $article = $this->article();
        $this->prix($article, $fournisseur, 15000);

        $this->post(route('admin.stock.bons.store'), [
            'fournisseur_id' => $fournisseur->id, 'emplacement_id' => $this->atelier()->id,
            'lignes' => [['article_id' => $article->id, 'quantite' => '10', 'prix_unitaire' => '15000']],
        ])->assertSessionHasNoErrors();
        $bon = BonCommande::firstOrFail();
        $this->assertNull($bon->numero);

        $this->post(route('admin.stock.bons.emettre', $bon))->assertRedirect();
        $this->assertSame('BC-' . now()->format('Y') . '-0001', $bon->refresh()->numero);

        $ligne = $bon->lignes()->first();
        $this->post(route('admin.stock.bons.recevoir', $bon), ['emplacement_id' => $this->atelier()->id, 'jeton' => 'abc123', 'quantites' => [$ligne->id => '4']])->assertSessionHasNoErrors();
        $this->assertSame(BonCommande::PARTIEL, $bon->refresh()->statut);
        $this->assertSame('4.000', $this->total($article));
        $this->assertSame(15000, $article->refresh()->cmp);

        // Renvoi du même formulaire : ignoré.
        $this->post(route('admin.stock.bons.recevoir', $bon), ['emplacement_id' => $this->atelier()->id, 'jeton' => 'abc123', 'quantites' => [$ligne->id => '4']]);
        $this->assertSame('4.000', $this->total($article));

        $this->post(route('admin.stock.bons.recevoir', $bon), ['emplacement_id' => $this->atelier()->id, 'jeton' => 'def456', 'quantites' => [$ligne->id => '99']])->assertSessionHasErrors('quantites.' . $ligne->id);
        $this->post(route('admin.stock.bons.recevoir', $bon), ['emplacement_id' => $this->atelier()->id, 'jeton' => 'ghi789', 'quantites' => [$ligne->id => '6']]);
        $this->assertSame(BonCommande::RECU, $bon->refresh()->statut);
        $this->get(route('admin.stock.bons.show', $bon))->assertOk()->assertSee('Reçu');
    }

    public function test_le_pdf_et_l_envoi_par_e_mail_du_bon(): void
    {
        Mail::fake();
        $service = app(PurchaseOrderService::class);
        $bon = $service->emettre($service->enregistrer(null, ['fournisseur_id' => $this->fournisseur()->id], [['article_id' => $this->article()->id, 'quantite' => '1', 'prix_unitaire' => 1000]], null));

        $pdf = $this->get(route('admin.stock.bons.pdf', $bon));
        $pdf->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $pdf->getContent());

        $this->post(route('admin.stock.bons.envoyer', $bon))->assertSessionHas('success');
        Mail::assertQueued(\App\Mail\PurchaseOrderMail::class, fn ($m) => $m->hasTo('fournisseur@exemple.test'));
        $this->get(route('admin.stock.bons.show', $bon))->assertOk()->assertSee('https://wa.me/22901000000', false);
    }

    public function test_la_liste_a_reapprovisionner_et_la_creation_groupee_des_bons(): void
    {
        $article = $this->articleEnStock('2', 1000, ['seuil_minimum' => 5, 'point_commande' => 8, 'quantite_cible' => 20]);
        $sans = $this->articleEnStock('1', 1000, ['seuil_minimum' => 5]);
        $fournisseur = $this->fournisseur();
        $this->prix($article, $fournisseur, 9000, ['prefere' => true]);

        $this->get(route('admin.stock.reappro.index'))->assertOk()->assertSee($fournisseur->raison_sociale)->assertSee($article->nom)->assertSee('18')->assertSee('Aucun fournisseur avec un prix valide');

        $this->post(route('admin.stock.reappro.store'), ['articles' => [$article->id, $sans->id]])->assertRedirect(route('admin.stock.bons.index', ['statut' => 'brouillon']));
        $bon = BonCommande::firstOrFail();
        $this->assertSame($fournisseur->id, $bon->fournisseur_id);
        $this->assertSame(18 * 9000, $bon->total);
        $this->post(route('admin.stock.reappro.store'), [])->assertSessionHasErrors('articles');
    }

    public function test_le_tableau_de_bord_n_affiche_que_des_donnees_reelles(): void
    {
        $capture = $this->capturerVue('admin.pages.stock.dashboard');
        $a = $this->articleEnStock('10', 2000, ['seuil_minimum' => 5, 'categorie_id' => $this->categorie()->id]);
        $b = $this->articleEnStock('1', 500, ['seuil_minimum' => 5]);
        app(\App\Services\Stock\StockService::class)->sortie($a->id, $this->atelier()->id, '2');

        $this->get(route('admin.stock.dashboard'))->assertOk()->assertSee('chart.js@4.4.1', false);

        $kpis = $capture['kpis'];
        $this->assertSame(8 * 2000 + 500, $kpis['valeur']);
        $this->assertSame(1, $kpis['sous_seuil']);
        $this->assertSame(['Acrylique' => 16000, 'Sans catégorie' => 500], $kpis['graphiques']['categories']);
        $flux = collect($kpis['graphiques']['flux'])->firstWhere('jour', now()->format('Y-m-d'));
        $this->assertSame(20000 + 500, $flux['entrees']);
        $this->assertSame(4000, $flux['sorties']);
        $this->assertCount(30, $kpis['graphiques']['flux']);
    }

    public function test_le_tableau_de_bord_admin_signale_les_alertes_de_stock(): void
    {
        $this->articleEnStock('1', 1000, ['seuil_minimum' => 5]);

        $this->get(route('admin.dashboard'))->assertOk()->assertSee('article(s) à réapprovisionner', false);
    }

    public function test_import_csv_rapport_ligne_par_ligne_et_mise_a_jour_par_reference(): void
    {
        $csv = "Référence;Nom;Type;Catégorie;Unité de stock;Unité d’achat;Coefficient d’achat;Seuil minimum;Point de commande;Quantité cible;Actif;Notes\n"
            . "IMP-1;Vinyle blanc;Matière première;Vinyle;m²;rouleau;25;10;15;50;oui;\n"
            . "IMP-2;Colle;Consommable;;litre;;;2;3;10;oui;\n"
            . "IMP-3;Sans unité;Matière première;;inconnue;;;;;;oui;\n"
            . ";Sans référence;Matière première;;feuille;;;;;;oui;\n"
            . "IMP-5;Mauvais type;Voiture;;feuille;;;;;;oui;\n";
        $fichier = UploadedFile::fake()->createWithContent('articles.csv', $csv);

        $this->post(route('admin.stock.articles.import.store'), ['fichier' => $fichier])->assertRedirect(route('admin.stock.articles.import'));
        $rapport = session('rapport');
        $this->assertSame(2, $rapport['crees']);
        $this->assertSame([4, 5, 6], array_column($rapport['erreurs'], 'ligne'));
        $this->assertSame('25.000', (string) Article::where('reference', 'IMP-1')->value('coefficient_achat'));
        $this->assertSame('Vinyle', Article::where('reference', 'IMP-1')->first()->categorie->nom);

        // Réimport : mise à jour par référence, pas de doublon.
        $this->post(route('admin.stock.articles.import.store'), ['fichier' => UploadedFile::fake()->createWithContent('articles.csv', str_replace('Vinyle blanc', 'Vinyle blanc brillant', $csv))]);
        $this->assertSame(2, session('rapport')['mis_a_jour']);
        $this->assertSame(2, Article::whereIn('reference', ['IMP-1', 'IMP-2'])->count());
        $this->assertSame('Vinyle blanc brillant', Article::where('reference', 'IMP-1')->value('nom'));
    }

    public function test_le_modele_d_import_et_l_export_sont_en_utf8_avec_bom_et_neutralisent_les_formules(): void
    {
        $this->article(['reference' => 'F-1', 'nom' => '=HYPERLINK("http://exemple.test")', 'notes' => '@cmd']);
        $this->article(['reference' => 'F-2', 'nom' => '+SOMME(A1)', 'notes' => '-1+1']);

        $export = $this->get(route('admin.stock.articles.export'));
        $contenu = $export->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $contenu);
        $this->assertStringContainsString("'=HYPERLINK", $contenu);
        $this->assertStringContainsString("'+SOMME(A1)", $contenu);
        $this->assertStringContainsString("'@cmd", $contenu);
        $this->assertStringContainsString("'-1+1", $contenu);
        $this->assertStringNotContainsString(';=HYPERLINK', $contenu);
        $this->assertStringContainsString('Référence;Nom;Type', $contenu);

        $modele = $this->get(route('admin.stock.articles.modele'))->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $modele);
        $this->assertStringContainsString('Unité de stock', $modele);
    }

    public function test_nomenclature_et_ordre_de_fabrication_par_l_interface(): void
    {
        $a = $this->articleEnStock('10', 1000);
        $fini = $this->article(['type' => 'produit_fini']);

        $this->post(route('admin.stock.nomenclatures.store'), ['article_id' => $fini->id, 'nom' => 'Trophée', 'actif' => '1', 'lignes' => [['composant_id' => $a->id, 'quantite' => '0,5', 'perte_pct' => '10']]])->assertSessionHasNoErrors();
        $this->post(route('admin.stock.ordres.store'), ['article_id' => $fini->id, 'emplacement_id' => $this->atelier()->id, 'quantite' => '4'])->assertSessionHasNoErrors();
        $ordre = OrdreFabrication::firstOrFail();

        $this->post(route('admin.stock.ordres.valider', $ordre))->assertSessionHasNoErrors();
        $this->assertSame('7.800', $this->total($a));
        $this->assertNotNull($ordre->refresh()->numero);
        $this->postJson(route('admin.stock.ordres.valider', $ordre))->assertForbidden();
    }

    public function test_inventaire_par_l_interface(): void
    {
        $a = $this->articleEnStock('10');
        $this->post(route('admin.stock.inventaires.store'), ['emplacement_id' => $this->atelier()->id, 'date_inventaire' => today()->toDateString()])->assertSessionHasNoErrors();
        $inventaire = \App\Models\Stock\Inventaire::firstOrFail();
        $ligne = $inventaire->lignes()->first();

        $this->put(route('admin.stock.inventaires.saisir', $inventaire), ['lignes' => [$ligne->id => ['comptee' => '7', 'motif' => 'Casse constatée']]])->assertSessionHasNoErrors();
        $this->post(route('admin.stock.inventaires.valider', $inventaire))->assertSessionHasNoErrors();

        $this->assertSame('7.000', $this->total($a));
        $this->putJson(route('admin.stock.inventaires.saisir', $inventaire), ['lignes' => [$ligne->id => ['comptee' => '1']]])->assertForbidden();
    }

    public function test_un_article_avec_mouvements_ne_peut_pas_etre_supprime(): void
    {
        $utilise = $this->articleEnStock('1');
        $libre = $this->article();

        $this->deleteJson(route('admin.stock.articles.destroy', $utilise))->assertForbidden();
        $this->delete(route('admin.stock.articles.destroy', $libre))->assertRedirect(route('admin.stock.articles.index'));
        $this->assertDatabaseHas('stock_articles', ['id' => $utilise->id]);
        $this->assertDatabaseMissing('stock_articles', ['id' => $libre->id]);
    }

    public function test_reglages_destinataire_et_referentiels(): void
    {
        $this->put(route('admin.stock.reglages.update'), ['alerte_destinataire' => 'gerant@exemple.test', 'prefixe_bc' => 'CMD', 'prefixe_of' => 'FAB'])->assertSessionHasNoErrors();
        $this->put(route('admin.stock.reglages.update'), ['alerte_destinataire' => 'pas-un-email', 'prefixe_bc' => 'CMD', 'prefixe_of' => 'FAB'])->assertSessionHasErrors('alerte_destinataire');
        $this->assertSame('gerant@exemple.test', app(\App\Services\Stock\StockSettings::class)->destinataireAlertes());

        $this->post(route('admin.stock.reglages.categories.store'), ['nom' => 'Résine'])->assertSessionHasNoErrors();
        $this->post(route('admin.stock.reglages.emplacements.store'), ['code' => 'entrepot', 'nom' => 'Entrepôt'])->assertSessionHasNoErrors();
        $this->put(route('admin.stock.reglages.emplacements.update', $this->atelier()), ['action' => 'desactiver'])->assertSessionHas('error');
        $this->assertTrue($this->atelier()->refresh()->actif);

        $service = app(PurchaseOrderService::class);
        $bon = $service->emettre($service->enregistrer(null, ['fournisseur_id' => $this->fournisseur()->id], [['article_id' => $this->article()->id, 'quantite' => '1', 'prix_unitaire' => 1000]], null));
        $this->assertStringStartsWith('CMD-', $bon->numero);
    }

    public function test_recherche_d_articles_avec_prix_du_fournisseur(): void
    {
        $article = $this->article(['nom' => 'Plaque recherchée']);
        $fournisseur = $this->fournisseur();
        $this->prix($article, $fournisseur, 12345, ['quantite_minimale' => 3]);

        $this->getJson(route('admin.stock.recherche.articles', ['q' => 'recherch', 'fournisseur_id' => $fournisseur->id]))->assertOk()
            ->assertJsonPath('results.0.id', $article->id)->assertJsonPath('results.0.prix', 12345)->assertJsonPath('results.0.quantite_minimale', '3');
    }

    public function test_la_commande_stock_alertes_est_planifiee_et_idempotente(): void
    {
        Mail::fake();
        app(\App\Services\Stock\StockSettings::class)->enregistrer(['alerte_destinataire' => 'alertes@exemple.test']);
        $this->articleEnStock('1', 1000, ['seuil_minimum' => 5]);

        $this->artisan('stock:alertes')->assertExitCode(0);
        $this->artisan('stock:alertes')->assertExitCode(0);
        Mail::assertQueued(\App\Mail\StockAlertMail::class, 1);

        $planifiees = collect(app(\Illuminate\Console\Scheduling\Schedule::class)->events())->map(fn ($e) => $e->command);
        $this->assertTrue($planifiees->contains(fn ($c) => str_contains((string) $c, 'stock:alertes')));
    }
}
