<?php

namespace Tests\Feature\Stock;

use App\Mail\StockAlertMail;
use App\Models\Stock\Alerte;
use App\Models\Stock\Article;
use App\Models\Stock\BonCommande;
use App\Services\Stock\PurchaseOrderService;
use App\Services\Stock\ReorderPlanner;
use App\Services\Stock\StockAlertService;
use App\Services\Stock\StockSettings;
use Illuminate\Support\Facades\Mail;

class ReorderAndAlertTest extends StockTestCase
{
    private function surveille(string $stock, array $seuils = []): Article
    {
        return $this->articleEnStock($stock, 1000, $seuils + ['seuil_minimum' => 5, 'point_commande' => 8, 'quantite_cible' => 20]);
    }

    public function test_etats_normal_a_commander_bas_et_rupture(): void
    {
        $normal = $this->surveille('10');
        $aCommander = $this->surveille('7');
        $bas = $this->surveille('3');
        $rupture = $this->surveille('0.001');
        $libre = $this->article();
        app(\App\Services\Stock\StockService::class)->sortie($rupture->id, $this->atelier()->id, '0.001');

        $this->assertSame('normal', $normal->etatPour('10.000'));
        $this->assertSame('a_commander', $aCommander->etatPour('7.000'));
        $this->assertSame('bas', $bas->etatPour('3.000'));
        $this->assertSame('rupture', $rupture->etatPour('0.000'));
        $this->assertSame('normal', $libre->etatPour('0.000'), 'Un article sans seuil n’est jamais en alerte.');

        // Les filtres SQL donnent le même résultat que le calcul PHP.
        foreach (['normal' => $normal, 'a_commander' => $aCommander, 'bas' => $bas, 'rupture' => $rupture] as $etat => $article) {
            $this->assertTrue(Article::etat($etat)->whereKey($article->id)->exists(), "Filtre SQL « $etat »");
        }
        $this->assertEqualsCanonicalizing([$aCommander->id, $bas->id, $rupture->id], Article::enAlerte()->pluck('id')->all());
    }

    public function test_quantite_suggeree_cible_moins_stock_moins_en_commande(): void
    {
        $fournisseur = $this->fournisseur();
        $article = $this->surveille('3');
        $this->prix($article, $fournisseur, 9000, ['prefere' => true]);

        $ligne = app(ReorderPlanner::class)->propositions()->first();
        $this->assertSame('17.000', $ligne['suggere']);
        $this->assertSame(17 * 9000, $ligne['total_ligne']);

        // Un brouillon pour cet article compte déjà comme « en commande » : plus rien à suggérer.
        app(PurchaseOrderService::class)->creerDepuisPropositions(null, null);
        $apres = app(ReorderPlanner::class)->propositions()->first();
        $this->assertSame('17.000', $apres['en_commande']);
        $this->assertSame('0.000', $apres['suggere']);
    }

    public function test_regroupement_par_fournisseur_avec_le_prix_prefere(): void
    {
        $a = $this->fournisseur('Fournisseur A');
        $b = $this->fournisseur('Fournisseur B');
        $x = $this->surveille('2');
        $y = $this->surveille('1');
        $z = $this->surveille('0.5');
        $sansFournisseur = $this->surveille('1');
        $this->prix($x, $a, 10000, ['prefere' => true]);
        $this->prix($x, $b, 9000);                  // moins cher mais pas préféré : A est retenu
        $this->prix($y, $b, 5000);                  // aucun préféré : le moins cher
        $this->prix($y, $a, 6000);
        $this->prix($z, $b, 100, ['valide_jusqu_au' => now()->subDay()->toDateString()]); // prix expiré : ignoré

        $bons = app(PurchaseOrderService::class)->creerDepuisPropositions(null, null);

        $this->assertCount(2, $bons);
        $bonA = $bons->firstWhere('fournisseur_id', $a->id);
        $bonB = $bons->firstWhere('fournisseur_id', $b->id);
        $this->assertSame([$x->id], $bonA->lignes->pluck('article_id')->all());
        $this->assertSame(10000, $bonA->lignes->first()->prix_unitaire);
        $this->assertSame([$y->id], $bonB->lignes->pluck('article_id')->all());
        $this->assertSame(5000, $bonB->lignes->first()->prix_unitaire);
        $this->assertSame(BonCommande::BROUILLON, $bonA->statut);
        $this->assertFalse(BonCommande::whereHas('lignes', fn ($q) => $q->whereIn('article_id', [$z->id, $sansFournisseur->id]))->exists());
    }

    public function test_conversion_en_unites_d_achat_et_quantite_minimale(): void
    {
        $article = $this->surveille('0', ['unite_achat_id' => $this->unite('rouleau')->id, 'coefficient_achat' => 5, 'seuil_minimum' => 10, 'point_commande' => 10, 'quantite_cible' => 22]);
        $this->prix($article, $this->fournisseur(), 7500, ['prefere' => true, 'quantite_minimale' => 6]);

        $ligne = app(ReorderPlanner::class)->propositions()->first();
        $this->assertSame('22.000', $ligne['suggere']);
        $this->assertSame('6.000', $ligne['quantite_achat']);   // 22 / 5 = 4,4 rouleaux, mais le minimum du fournisseur est 6
    }

    public function test_une_seule_alerte_par_jour_tant_que_l_etat_ne_change_pas(): void
    {
        Mail::fake();
        app(StockSettings::class)->enregistrer(['alerte_destinataire' => 'alertes@exemple.test']);
        $article = $this->surveille('3');
        $service = app(StockAlertService::class);

        $premier = $service->envoyer();
        $this->assertSame(1, $premier['envoyees']);
        Mail::assertQueued(StockAlertMail::class, 1);

        // Même jour, même état : rien de plus.
        $this->assertSame(0, $service->envoyer()['envoyees']);
        Mail::assertQueued(StockAlertMail::class, 1);

        // L'état change (stock bas puis rupture) : nouvelle alerte immédiate.
        app(\App\Services\Stock\StockService::class)->sortie($article->id, $this->atelier()->id, '3');
        $this->assertSame(1, $service->envoyer()['envoyees']);
        Mail::assertQueued(StockAlertMail::class, 2);

        // Le lendemain, l'alerte persistante est rappelée une fois.
        Alerte::query()->update(['notifie_le' => today()->subDay()]);
        $this->assertSame(1, $service->envoyer()['envoyees']);
        Mail::assertQueued(StockAlertMail::class, 3);
        $this->assertSame(0, $service->envoyer()['envoyees']);
    }

    public function test_sans_destinataire_aucun_envoi_et_rien_n_est_marque_comme_notifie(): void
    {
        Mail::fake();
        $this->surveille('1');

        $resultat = app(StockAlertService::class)->envoyer();

        $this->assertSame(0, $resultat['envoyees']);
        $this->assertNotNull($resultat['raison']);
        Mail::assertNothingQueued();
        $this->assertSame(0, Alerte::count());
    }

    public function test_retour_a_la_normale_efface_l_alerte_puis_une_rechute_est_notifiee(): void
    {
        Mail::fake();
        app(StockSettings::class)->enregistrer(['alerte_destinataire' => 'alertes@exemple.test']);
        $article = $this->surveille('3');
        $service = app(StockAlertService::class);
        $service->envoyer();

        app(\App\Services\Stock\StockService::class)->entree($article->id, $this->atelier()->id, '20');
        $service->envoyer();
        $this->assertSame(0, Alerte::count());

        app(\App\Services\Stock\StockService::class)->sortie($article->id, $this->atelier()->id, '20');
        $this->assertSame(1, $service->envoyer()['envoyees']);
    }

    public function test_alertes_de_prix_expire_et_de_bon_de_commande_en_retard(): void
    {
        Mail::fake();
        app(StockSettings::class)->enregistrer(['alerte_destinataire' => 'alertes@exemple.test']);
        $article = $this->article();
        $fournisseur = $this->fournisseur();
        $this->prix($article, $fournisseur, 1000, ['valide_jusqu_au' => now()->subDays(2)->toDateString()]);
        $orders = app(PurchaseOrderService::class);
        $bon = $orders->emettre($orders->enregistrer(null, ['fournisseur_id' => $fournisseur->id, 'date_livraison_prevue' => now()->subDay()->toDateString()], [['article_id' => $article->id, 'quantite' => '1', 'prix_unitaire' => 1000]], null));

        $courantes = app(StockAlertService::class)->courantes();

        $this->assertArrayHasKey('prix:' . $this->prixId($article, $fournisseur), $courantes);
        $this->assertArrayHasKey('bc:' . $bon->id, $courantes);
        $this->assertTrue($bon->refresh()->estEnRetard());
        $this->assertSame(2, app(StockAlertService::class)->envoyer()['envoyees']);
        Mail::assertQueued(StockAlertMail::class, fn (StockAlertMail $m) => count($m->alertes) === 2);
    }

    private function prixId(Article $article, $fournisseur): int
    {
        return (int) \App\Models\Stock\FournisseurArticle::where('article_id', $article->id)->where('fournisseur_id', $fournisseur->id)->value('id');
    }
}
