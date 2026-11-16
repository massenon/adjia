<?php

namespace Tests\Feature\Stock;

use App\Models\Stock\Mouvement;
use App\Models\Stock\Niveau;
use App\Services\Stock\StockInsuffisantException;
use App\Services\Stock\StockService;
use App\Services\Stock\StockSettings;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use LogicException;

class StockServiceTest extends StockTestCase
{
    private function service(): StockService
    {
        return app(StockService::class);
    }

    public function test_entree_cree_le_niveau_le_mouvement_et_le_cmp(): void
    {
        $article = $this->article();
        $mouvement = $this->service()->entree($article->id, $this->atelier()->id, '10', 'entree_achat', ['cout' => 1000, 'reference' => 'BC-TEST']);

        $this->assertSame('10.000', $this->total($article));
        $this->assertSame('10.000', $mouvement->solde_apres);
        $this->assertSame(1000, $article->refresh()->cmp);
    }

    public function test_le_cmp_est_recalcule_a_chaque_entree_et_les_sorties_ne_le_changent_pas(): void
    {
        $article = $this->articleEnStock('10', 1000);
        $this->service()->entree($article->id, $this->atelier()->id, '5', 'entree_achat', ['cout' => 1600]);
        $this->assertSame(1200, $article->refresh()->cmp);

        $sortie = $this->service()->sortie($article->id, $this->atelier()->id, '3', 'sortie_fabrication');
        $this->assertSame(1200, $article->refresh()->cmp);
        $this->assertSame(1200, $sortie->cout_unitaire);
        $this->assertSame('12.000', $this->total($article));
    }

    public function test_le_cmp_tient_compte_du_stock_de_tous_les_emplacements(): void
    {
        $article = $this->articleEnStock('10', 1000);
        $this->service()->entree($article->id, $this->magasin()->id, '10', 'entree_achat', ['cout' => 2000]);

        $this->assertSame(1500, $article->refresh()->cmp);
    }

    public function test_le_stock_ne_devient_jamais_negatif(): void
    {
        $article = $this->articleEnStock('4');

        try {
            $this->service()->sortie($article->id, $this->atelier()->id, '5');
            $this->fail('Une sortie supérieure au stock doit être refusée.');
        } catch (StockInsuffisantException $e) {
            $this->assertSame('4', $e->disponible);
        }
        $this->assertSame('4.000', $this->total($article));
        $this->assertSame(1, Mouvement::where('article_id', $article->id)->count());
    }

    public function test_le_negatif_n_est_possible_que_par_reglage_explicite(): void
    {
        app(StockSettings::class)->enregistrer(['autoriser_negatif' => '1']);
        $article = $this->articleEnStock('4');

        $this->service()->sortie($article->id, $this->atelier()->id, '5');

        $this->assertSame('-1.000', $this->total($article));
    }

    public function test_deux_sorties_successives_ne_depassent_jamais_le_stock(): void
    {
        $article = $this->articleEnStock('10');
        $requetes = [];
        DB::listen(function ($q) use (&$requetes) {
            $requetes[] = $q->sql;
        });

        $this->service()->sortie($article->id, $this->atelier()->id, '6');
        $refus = 0;
        try {
            $this->service()->sortie($article->id, $this->atelier()->id, '6');
        } catch (StockInsuffisantException) {
            $refus++;
        }

        $this->assertSame(1, $refus);
        $this->assertSame('4.000', $this->total($article));
        // L'article et son niveau sont lus sous verrou (SELECT … FOR UPDATE) : deux sorties simultanées sont sérialisées.
        $this->assertGreaterThanOrEqual(2, count(array_filter($requetes, fn ($sql) => str_contains($sql, 'for update'))));
    }

    public function test_le_journal_est_en_ecriture_seule(): void
    {
        $article = $this->articleEnStock('10');
        $mouvement = Mouvement::where('article_id', $article->id)->firstOrFail();

        foreach ([
            fn () => $mouvement->update(['motif' => 'modifié']),
            fn () => $mouvement->delete(),
            fn () => Mouvement::query()->update(['motif' => 'x']),
            fn () => Mouvement::query()->delete(),
        ] as $tentative) {
            try {
                $tentative();
                $this->fail('Le journal des mouvements doit refuser toute modification.');
            } catch (LogicException) {
                $this->addToAssertionCount(1);
            }
        }
        $this->assertNull(Mouvement::where('article_id', $article->id)->first()->motif);
    }

    public function test_une_correction_se_fait_par_un_mouvement_inverse(): void
    {
        $article = $this->articleEnStock('10');
        $this->service()->sortie($article->id, $this->atelier()->id, '4', 'perte_casse', ['motif' => 'Casse']);
        $this->service()->entree($article->id, $this->atelier()->id, '4', 'retour', ['motif' => 'Correction de la casse saisie par erreur']);

        $this->assertSame('10.000', $this->total($article));
        $this->assertSame(3, Mouvement::where('article_id', $article->id)->count());
    }

    public function test_la_cle_d_idempotence_n_ecrit_qu_une_fois(): void
    {
        $article = $this->articleEnStock('10');
        $a = $this->service()->sortie($article->id, $this->atelier()->id, '2', 'sortie_vente', ['cle' => 'vente:ligne:1']);
        $b = $this->service()->sortie($article->id, $this->atelier()->id, '2', 'sortie_vente', ['cle' => 'vente:ligne:1']);

        $this->assertSame($a->id, $b->id);
        $this->assertSame('8.000', $this->total($article));
    }

    public function test_transfert_entre_emplacements(): void
    {
        $article = $this->articleEnStock('10');
        [$sortie, $entree] = $this->service()->transferer($article->id, $this->atelier()->id, $this->magasin()->id, '3');

        $this->assertSame($sortie->groupe_transfert, $entree->groupe_transfert);
        $this->assertSame('7.000', (string) Niveau::where('article_id', $article->id)->where('emplacement_id', $this->atelier()->id)->value('quantite'));
        $this->assertSame('3.000', (string) Niveau::where('article_id', $article->id)->where('emplacement_id', $this->magasin()->id)->value('quantite'));
        $this->assertSame('10.000', $this->total($article));
        $this->assertSame(1000, $article->refresh()->cmp);
    }

    public function test_transfert_refuse_si_stock_insuffisant_et_rien_n_est_ecrit(): void
    {
        $article = $this->articleEnStock('2');

        $this->expectException(StockInsuffisantException::class);
        try {
            $this->service()->transferer($article->id, $this->atelier()->id, $this->magasin()->id, '3');
        } finally {
            $this->assertSame('2.000', $this->total($article));
            $this->assertSame(1, Mouvement::where('article_id', $article->id)->count());
        }
    }

    public function test_ajustement_vers_la_quantite_comptee(): void
    {
        $article = $this->articleEnStock('10');
        $mouvement = $this->service()->ajusterVers($article->id, $this->atelier()->id, '7.5', ['motif' => 'Comptage']);

        $this->assertSame('-2.500', $mouvement->quantite);
        $this->assertSame('7.500', $this->total($article));
        $this->assertNull($this->service()->ajusterVers($article->id, $this->atelier()->id, '7.5'));
    }

    public function test_sens_incoherent_ou_quantite_nulle_refuses(): void
    {
        $article = $this->articleEnStock('10');
        $this->expectException(InvalidArgumentException::class);
        $this->service()->enregistrer($article->id, $this->atelier()->id, 'sortie_vente', '3');
    }
}
