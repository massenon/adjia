<?php

namespace Tests\Feature\Caisse;

use App\Exceptions\Caisse\CaisseException;
use App\Models\Caisse\Mouvement;
use App\Models\Caisse\Retour;
use App\Models\Caisse\Session;
use App\Models\Caisse\Vente;
use App\Models\Facturation\Document;
use App\Models\Facturation\Paiement;
use App\Models\Stock\Mouvement as MouvementStock;
use App\Services\Caisse\CashSessionService;
use App\Services\Caisse\ReturnService;
use App\Services\Caisse\SyncService;

class SyncEtRetourTest extends CaisseTestCase
{
    public function test_rejouer_trois_fois_le_meme_uuid_ne_cree_qu_une_vente(): void
    {
        $session = $this->ouvrirCaisse();
        $charge = $this->charge($session, [$this->ligne($this->produit())], [['mode' => 'especes', 'montant' => 11800]], ['hors_ligne' => true, 'numero_provisoire' => 'LOC-0007']);

        $statuts = [];
        $tickets = [];
        foreach (range(1, 3) as $i) {
            $r = app(SyncService::class)->synchroniser([$charge], $this->caissier)['resultats'][0];
            $statuts[] = $r['statut'];
            $tickets[] = $r['ticket_numero'];
        }

        $this->assertSame(['ok', 'doublon', 'doublon'], $statuts);
        $this->assertCount(1, array_unique($tickets));
        $this->assertSame(1, Vente::count());
        $this->assertSame(1, Document::where('type', 'facture')->count());
        $this->assertSame(1, Paiement::count());
        $this->assertSame(1, \DB::table('caisse_paiements')->count());
        $this->assertSame('LOC-0007', Vente::first()->numero_provisoire);
        $this->assertTrue(Vente::first()->hors_ligne);
    }

    public function test_une_synchronisation_partielle_isole_l_erreur_et_n_en_perd_aucune(): void
    {
        $session = $this->ouvrirCaisse();
        $produit = $this->produit();
        $bonne1 = $this->charge($session, [$this->ligne($produit)], [['mode' => 'especes', 'montant' => 11800]]);
        $mauvaise = $this->charge($session, [$this->ligne($produit)], [['mode' => 'especes', 'montant' => 100]]);          // paiement insuffisant
        $invalide = ['uuid' => 'pas-un-uuid', 'lignes' => []];
        $bonne2 = $this->charge($session, [$this->ligne($produit, '2')], [['mode' => 'especes', 'montant' => 23600]]);

        $rapport = app(SyncService::class)->synchroniser([$bonne1, $mauvaise, $invalide, $bonne2], $this->caissier);

        $this->assertSame(2, $rapport['ok']);
        $this->assertSame(2, $rapport['erreurs']);
        $this->assertCount(4, $rapport['resultats']);                 // une réponse par vente envoyée : rien n'est perdu en silence
        $this->assertSame(['ok', 'erreur', 'erreur', 'ok'], array_column($rapport['resultats'], 'statut'));
        $this->assertStringContainsString('insuffisant', $rapport['resultats'][1]['erreur']);
        $this->assertFalse($rapport['resultats'][1]['reessayer']);
        $this->assertSame(2, Vente::count());
        $this->assertSame([1, 2], Vente::orderBy('id')->pluck('ticket_sequence')->all());   // la vente refusée n'a consommé aucun numéro

        // Après correction, la vente refusée repart avec le même UUID.
        $mauvaise['paiements'] = [['mode' => 'especes', 'montant' => 11800]];
        $this->assertSame('ok', app(SyncService::class)->synchroniser([$mauvaise], $this->caissier)['resultats'][0]['statut']);
    }

    public function test_l_api_de_synchronisation_est_idempotente_et_protegee(): void
    {
        $session = $this->ouvrirCaisse();
        $charge = $this->charge($session, [$this->ligne($this->produit())], [['mode' => 'especes', 'montant' => 11800]]);

        $this->postJson(route('admin.caisse.api.ventes.sync'), ['ventes' => [$charge]])->assertUnauthorized();

        $this->actingAs($this->caissier);
        $premier = $this->postJson(route('admin.caisse.api.ventes.sync'), ['ventes' => [$charge]])->assertOk()->json('resultats.0');
        $second = $this->postJson(route('admin.caisse.api.ventes.sync'), ['ventes' => [$charge]])->assertOk()->json('resultats.0');

        $this->assertSame('ok', $premier['statut'], json_encode($premier));
        $this->assertSame('doublon', $second['statut']);
        $this->assertSame($premier['ticket_numero'], $second['ticket_numero']);
        $this->assertSame($premier['facture_numero'], $second['facture_numero']);
        $this->assertSame(1, Vente::count());
        $this->postJson(route('admin.caisse.api.ventes.sync'), ['ventes' => []])->assertStatus(422);
    }

    public function test_une_vente_hors_ligne_dont_la_session_est_cloturee_rejoint_la_session_ouverte(): void
    {
        $ancienne = $this->ouvrirCaisse();
        $charge = $this->charge($ancienne, [$this->ligne($this->produit())], [['mode' => 'especes', 'montant' => 11800]], ['hors_ligne' => true]);
        app(CashSessionService::class)->cloturer($ancienne, $this->caissier, 10000, null);
        $nouvelle = $this->ouvrirCaisse();

        [$vente] = $this->valider($charge);

        $this->assertSame($nouvelle->id, $vente->session_id);
        $this->assertSame('session_rattachee', $vente->avertissements[0]['type']);
        $this->assertSame(0, $ancienne->refresh()->ventes()->count());   // la session clôturée n'a pas bougé
    }

    public function test_retour_partiel_par_avoir_remet_en_stock_et_rembourse_dans_la_session_ouverte(): void
    {
        $session = $this->ouvrirCaisse('atelier', 5000);
        $produit = $this->produit(5000, 'Porte-clés');
        $article = $this->articleSuivi($produit, '10');
        [$vente] = $this->valider($this->charge($session, [$this->ligne($produit, '4', 5000)], [['mode' => 'especes', 'montant' => 23600]]));
        $this->assertSame('6.000', $this->total($article));
        $zAvant = app(CashSessionService::class)->cloturer($session, $this->caissier, 28600, null);
        $rapportAvant = $zAvant->rapport;

        $session2 = $this->ouvrirCaisse('atelier', 1000);
        $ligne = $vente->lignes->first();
        $retour = app(ReturnService::class)->retourner($vente, [$ligne->id => '1'], 'Gravure ratée', 'especes', $this->caissier);

        $this->assertSame(5900, $retour->montant);                   // 1 × 5 000 HT + 18 %
        $avoir = $retour->avoir;
        $this->assertSame('emis', $avoir->statut);
        $this->assertMatchesRegularExpression('/^AV-\d{4}-0001$/', $avoir->numero);
        $this->assertSame($vente->document_id, $avoir->parent_id);
        $this->assertSame('payee', $vente->document->refresh()->statut);
        $this->assertSame(5900, $vente->document->montant_avoirs);
        $this->assertSame('7.000', $this->total($article));          // 1 pièce remise en stock
        $this->assertSame(1, MouvementStock::where('type', 'retour')->count());
        $mouvement = Mouvement::where('session_id', $session2->id)->firstOrFail();
        $this->assertSame([Mouvement::RETOUR, 5900, 'especes'], [$mouvement->type, $mouvement->montant, $mouvement->mode]);
        $this->assertSame('retour_partiel', $vente->fresh(['document'])->etat());
        $this->assertDatabaseHas('caisse_journal', ['action' => 'retour', 'cible_id' => $vente->id]);

        // La session d'origine (clôturée) n'a pas changé d'un franc.
        $this->assertEquals($rapportAvant, $zAvant->refresh()->rapport);
        $this->assertSame(0, Mouvement::where('session_id', $session->id)->count());

        // Retour du reste : la facture est « annulée par avoir », puis plus aucun retour possible.
        app(ReturnService::class)->retourner($vente->refresh(), null, 'Client mécontent', 'especes', $this->caissier);
        $this->assertSame('annulee', $vente->document->refresh()->statut);
        $this->assertSame('10.000', $this->total($article));
        $this->assertFalse($this->caissier->can('retourner', $vente->fresh(['document'])));
    }

    public function test_le_retour_exige_un_motif_une_caisse_ouverte_et_la_permission(): void
    {
        $session = $this->ouvrirCaisse();
        [$vente] = $this->valider($this->charge($session, [$this->ligne($this->produit())], [['mode' => 'especes', 'montant' => 11800]]));

        try {
            app(ReturnService::class)->retourner($vente, null, '  ', 'especes', $this->caissier);
            $this->fail('Retour sans motif accepté.');
        } catch (CaisseException $e) {
            $this->assertStringContainsString('motif', $e->getMessage());
        }
        app(CashSessionService::class)->cloturer($session, $this->caissier, 21800, null);
        try {
            app(ReturnService::class)->retourner($vente->refresh(), null, 'Erreur', 'especes', $this->caissier);
            $this->fail('Retour accepté sans caisse ouverte.');
        } catch (CaisseException $e) {
            $this->assertStringContainsString('Ouvrez la caisse', $e->getMessage());
        }
        $this->assertSame(0, Retour::count());
        $this->assertSame(0, Document::where('type', 'avoir')->count());   // l'avoir n'a pas été créé : tout est annulé

        $sansDroit = $this->adminAvec(['caisse-voir']);
        $this->actingAs($sansDroit)->postJson(route('admin.caisse.ventes.retour', $vente), ['motif' => 'x', 'mode' => 'especes', 'tout' => 1])->assertForbidden();
    }

    public function test_retour_avec_remise_globale_rembourse_au_prorata(): void
    {
        $session = $this->ouvrirCaisse();
        $produit = $this->produit(10000);
        [$vente] = $this->valider($this->charge($session, [$this->ligne($produit, '2')], [['mode' => 'especes', 'montant' => 21240]], ['remise_globale' => ['type' => 'pct', 'valeur' => '10']]));
        $this->assertSame(21240, $vente->total_ttc);                  // 20 000 − 10 % = 18 000 HT, +18 %

        $retour = app(ReturnService::class)->retourner($vente, [$vente->lignes->firstWhere('type', 'article')->id => '1'], 'Un seul article', 'especes', $this->caissier);

        $this->assertSame(10620, $retour->montant);                  // la moitié exactement : 9 000 HT + 18 %
    }

    public function test_un_retour_inconnu_ou_depassant_la_quantite_est_refuse(): void
    {
        $session = $this->ouvrirCaisse();
        [$vente] = $this->valider($this->charge($session, [$this->ligne($this->produit(), '1')], [['mode' => 'especes', 'montant' => 11800]]));

        $this->expectException(CaisseException::class);
        app(ReturnService::class)->retourner($vente, [$vente->lignes->first()->id => '2'], 'Trop', 'especes', $this->caissier);
    }
}
