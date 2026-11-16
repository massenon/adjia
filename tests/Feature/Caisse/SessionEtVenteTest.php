<?php

namespace Tests\Feature\Caisse;

use App\Exceptions\Caisse\CaisseException;
use App\Models\Caisse\Mouvement;
use App\Models\Caisse\Session;
use App\Models\Caisse\Vente;
use App\Models\Crm\Client;
use App\Models\Facturation\Document;
use App\Models\Stock\Mouvement as MouvementStock;
use App\Services\Caisse\CashSessionService;

class SessionEtVenteTest extends CaisseTestCase
{
    public function test_une_seule_session_ouverte_par_point_de_vente_et_par_caissier(): void
    {
        $this->ouvrirCaisse('atelier');

        try {
            $this->ouvrirCaisse('atelier', 0, $this->creerUtilisateur(1));
            $this->fail('Deux sessions ouvertes sur le même point de vente.');
        } catch (CaisseException $e) {
            $this->assertStringContainsString('déjà ouverte', $e->getMessage());
        }
        try {
            $this->ouvrirCaisse('boutique');
            $this->fail('Un caissier ne peut ouvrir qu’une caisse à la fois.');
        } catch (CaisseException $e) {
            $this->assertStringContainsString('déjà une caisse ouverte', $e->getMessage());
        }
        $this->assertSame(1, Session::where('statut', 'ouverte')->count());
    }

    public function test_la_cloture_calcule_l_ecart_fige_le_rapport_z_et_rend_la_session_immuable(): void
    {
        $session = $this->ouvrirCaisse('atelier', 10000);
        $produit = $this->produit(10000);
        [$vente] = $this->valider($this->charge($session, [$this->ligne($produit)], [['mode' => 'especes', 'montant' => 12000]]));
        app(CashSessionService::class)->mouvement($session, $this->caissier, Mouvement::RETRAIT, 2000, 'Dépôt en banque', 'BORD-1');

        $cloturee = app(CashSessionService::class)->cloturer($session, $this->caissier, 19500, 'RAS');

        // Attendu : fond 10 000 + 11 800 espèces − 2 000 retrait = 19 800 ; compté 19 500 => écart -300.
        $this->assertSame(19800, $cloturee->especes_theoriques);
        $this->assertSame(-300, $cloturee->ecart);
        $this->assertMatchesRegularExpression('/^Z-\d{4}-0001$/', $cloturee->numero_z);
        $this->assertNull($cloturee->cle_ouverte);
        $r = $cloturee->rapport;
        $this->assertSame(1, $r['ventes']);
        $this->assertSame(11800, $r['total_ttc']);
        $this->assertSame(['especes' => 11800], $r['par_mode']);
        $this->assertSame(2000, $r['retraits']);
        $this->assertSame(-300, $r['ecart']);

        $this->expectException(CaisseException::class);
        $cloturee->update(['note_cloture' => 'modifiée']);
    }

    public function test_une_session_cloturee_refuse_toute_nouvelle_vente_et_tout_mouvement(): void
    {
        $session = $this->ouvrirCaisse('atelier');
        app(CashSessionService::class)->cloturer($session, $this->caissier, 10000, null);

        try {
            app(CashSessionService::class)->mouvement($session->refresh(), $this->caissier, Mouvement::DEPOT, 500, 'Test');
            $this->fail('Mouvement accepté sur session clôturée.');
        } catch (CaisseException) {
            $this->addToAssertionCount(1);
        }
        $this->expectException(CaisseException::class);   // aucune caisse ouverte : la vente est refusée
        $this->valider($this->charge($session, [$this->ligne($this->produit())], [['mode' => 'especes', 'montant' => 11800]]));
    }

    public function test_la_cloture_est_bloquee_tant_que_des_ventes_hors_ligne_attendent(): void
    {
        $session = $this->ouvrirCaisse();

        try {
            app(CashSessionService::class)->cloturer($session, $this->caissier, 10000, null, 2);
            $this->fail('Clôture acceptée avec des ventes en attente.');
        } catch (CaisseException $e) {
            $this->assertStringContainsString('2 vente(s) hors ligne', $e->getMessage());
        }
        $this->assertTrue($session->refresh()->estOuverte());
    }

    public function test_vente_en_especes_avec_rendu_cree_une_facture_emise_et_payee(): void
    {
        $session = $this->ouvrirCaisse();
        $produit = $this->produit(10000);

        [$vente, $doublon] = $this->valider($this->charge($session, [$this->ligne($produit, '1')], [['mode' => 'especes', 'montant' => 15000]]));

        $this->assertFalse($doublon);
        $this->assertSame(11800, $vente->total_ttc);          // 10 000 HT + TVA 18 %
        $this->assertSame(15000, $vente->montant_recu);
        $this->assertSame(3200, $vente->rendu);
        $this->assertMatchesRegularExpression('/^TK-\d{4}-0001$/', $vente->ticket_numero);
        $facture = $vente->document;
        $this->assertSame('payee', $facture->statut);
        $this->assertMatchesRegularExpression('/^FAC-\d{4}-0001$/', $facture->numero);
        $this->assertSame(11800, $facture->montant_paye);
        $this->assertSame([['especes', 11800]], $facture->paiements->map(fn ($p) => [$p->mode, $p->montant])->all());
        $this->assertSame(11800, $vente->paiements->first()->montant);
        $this->assertSame(15000, $vente->paiements->first()->recu);
        // La facture est immuable (module Facturation).
        $this->expectException(\App\Exceptions\Facturation\DocumentImmuableException::class);
        $facture->update(['total_ttc' => 1]);
    }

    public function test_paiement_mixte_especes_et_mobile_money(): void
    {
        $session = $this->ouvrirCaisse();
        $produit = $this->produit(10000);

        [$vente] = $this->valider($this->charge($session, [$this->ligne($produit, '1')], [
            ['mode' => 'mobile_money', 'montant' => 6000, 'operateur' => 'mtn', 'reference' => 'MP2611.1234'],
            ['mode' => 'especes', 'montant' => 6000],
        ]));

        $this->assertSame(200, $vente->rendu);
        $modes = $vente->paiements->mapWithKeys(fn ($p) => [$p->mode => $p->montant])->all();
        $this->assertSame(['especes' => 5800, 'mobile_money' => 6000], $modes);
        $this->assertSame('payee', $vente->document->statut);
        $this->assertSame('MTN MP2611.1234', $vente->document->paiements->firstWhere('mode', 'mobile_money')->reference);
    }

    public function test_les_paiements_invalides_sont_refuses_sans_creer_ni_ticket_ni_facture(): void
    {
        $session = $this->ouvrirCaisse();
        $produit = $this->produit(10000);
        $cas = [
            'insuffisant' => [[['mode' => 'especes', 'montant' => 5000]], 'Paiement insuffisant'],
            'reference manquante' => [[['mode' => 'carte', 'montant' => 11800]], 'référence'],
            'operateur manquant' => [[['mode' => 'mobile_money', 'montant' => 11800, 'reference' => 'X1']], 'opérateur'],
            'depassement hors espèces' => [[['mode' => 'virement', 'montant' => 20000, 'reference' => 'V1']], 'dépassent'],
        ];
        foreach ($cas as $nom => [$paiements, $message]) {
            try {
                $this->valider($this->charge($session, [$this->ligne($produit)], $paiements));
                $this->fail("Paiement accepté : $nom");
            } catch (CaisseException $e) {
                $this->assertStringContainsString($message, $e->getMessage(), $nom);
            }
        }
        $this->assertSame(0, Vente::count());
        $this->assertSame(0, Document::count());

        // Aucun numéro n'a été consommé : la première vraie vente reçoit le n° 1 (séquence sans trou).
        [$v1] = $this->valider($this->charge($session, [$this->ligne($produit)], [['mode' => 'especes', 'montant' => 11800]]));
        [$v2] = $this->valider($this->charge($session, [$this->ligne($produit)], [['mode' => 'especes', 'montant' => 11800]]));
        $this->assertSame([1, 2], [$v1->ticket_sequence, $v2->ticket_sequence]);
        $this->assertSame([1, 2], [$v1->document->sequence, $v2->document->sequence]);
    }

    public function test_remise_par_ligne_et_globale_avec_permission_et_plafonds(): void
    {
        $session = $this->ouvrirCaisse();
        $produit = $this->produit(10000);

        // Permission OK, plafond de ligne 20 % : 10 % passe, 25 % est refusé.
        [$vente] = $this->valider($this->charge($session, [$this->ligne($produit, '2', 10000, '10')], [['mode' => 'especes', 'montant' => 21240]],
            ['remise_globale' => ['type' => 'montant', 'valeur' => '1000']]));
        // 2 × 10 000 − 10 % = 18 000 HT ; − 1 000 globale = 17 000 HT ; + 18 % = 20 060.
        $this->assertSame(17000, $vente->total_ht);
        $this->assertSame(20060, $vente->total_ttc);
        $this->assertSame(3000, $vente->remise_totale);
        $this->assertSame(21240 - 20060, $vente->rendu);
        $this->assertDatabaseHas('caisse_journal', ['action' => 'remise', 'cible_id' => $vente->id]);

        foreach ([
            [[$this->ligne($produit, '1', 10000, '25')], null, 'plafond'],
            [[$this->ligne($produit)], ['type' => 'pct', 'valeur' => '15'], 'plafond'],
        ] as [$lignes, $globale, $message]) {
            try {
                $this->valider($this->charge($session, $lignes, [['mode' => 'especes', 'montant' => 50000]], ['remise_globale' => $globale]));
                $this->fail('Remise hors plafond acceptée.');
            } catch (CaisseException $e) {
                $this->assertStringContainsString($message, $e->getMessage());
            }
        }
    }

    public function test_sans_la_permission_caisse_remise_toute_remise_est_refusee(): void
    {
        $vendeur = $this->adminAvec(['caisse-vendre']);
        $session = $this->ouvrirCaisse('atelier', 0, $vendeur);

        $this->expectException(CaisseException::class);
        $this->expectExceptionMessage('pas le droit');
        $this->valider($this->charge($session, [$this->ligne($this->produit(), '1', 10000, '5')], [['mode' => 'especes', 'montant' => 12000]]), $vendeur);
    }

    public function test_stock_decompte_pour_un_article_suivi_et_pas_pour_un_produit_fabrique_sur_commande(): void
    {
        $session = $this->ouvrirCaisse('atelier');
        $suivi = $this->produit(5000, 'Porte-clés');
        $surMesure = $this->produit(20000, 'Enseigne sur mesure');
        $article = $this->articleSuivi($suivi, '10');

        [$vente] = $this->valider($this->charge($session, [$this->ligne($suivi, '3', 5000), $this->ligne($surMesure, '1', 20000)], [['mode' => 'especes', 'montant' => 41300]]));

        $this->assertSame('7.000', $this->total($article));
        $mouvement = MouvementStock::where('article_id', $article->id)->where('type', 'sortie_vente')->firstOrFail();
        $this->assertSame('-3.000', $mouvement->quantite);
        $this->assertSame($this->pv('atelier')->emplacement_id, $mouvement->emplacement_id);
        $this->assertSame(1, MouvementStock::where('type', 'sortie_vente')->count());      // le produit sur mesure (999) n'a aucun mouvement
        $this->assertSame([true, false], $vente->lignes->map(fn ($l) => $l->suivi)->all());
        $this->assertSame(999, (int) \DB::table('products')->where('id', $surMesure)->value('Quantity'));
    }

    public function test_un_stock_insuffisant_avertit_sans_bloquer_la_vente(): void
    {
        $session = $this->ouvrirCaisse('atelier');
        $produit = $this->produit(5000);
        $article = $this->articleSuivi($produit, '1');

        [$vente] = $this->valider($this->charge($session, [$this->ligne($produit, '3', 5000)], [['mode' => 'especes', 'montant' => 17700]]));

        $this->assertSame('payee', $vente->document->statut);
        $this->assertSame('stock_insuffisant', $vente->avertissements[0]['type']);
        $this->assertSame('1.000', $this->total($article));            // aucune sortie partielle
        $this->assertFalse($vente->lignes->first()->suivi);
    }

    public function test_un_client_identifie_est_cree_dans_le_crm_et_une_interaction_est_journalisee(): void
    {
        $session = $this->ouvrirCaisse();
        [$vente] = $this->valider($this->charge($session, [$this->ligne($this->produit())], [['mode' => 'especes', 'montant' => 11800]],
            ['client' => ['nom' => 'Awa Test', 'telephone' => '+229 01 00 00 00 09']]));

        $client = Client::where('telephone', '+2290100000009')->firstOrFail();
        $this->assertSame($client->id, $vente->client_id);
        $this->assertSame($client->id, $vente->document->client_id);
        $this->assertSame(1, $client->interactions()->count());

        // Même téléphone : le client existant est réutilisé, pas dupliqué.
        $this->valider($this->charge($session, [$this->ligne($this->produit())], [['mode' => 'especes', 'montant' => 11800]], ['client' => ['nom' => 'Awa', 'telephone' => '+229 01 00 00 00 09']]));
        $this->assertSame(1, Client::count());
        $this->assertSame(2, $client->interactions()->count());
    }

    public function test_ligne_libre_et_vente_sans_tva(): void
    {
        app(\App\Services\Facturation\Parametres::class)->enregistrer(['tva_active' => '0']);
        $session = $this->ouvrirCaisse();

        [$vente] = $this->valider($this->charge($session, [['produit_id' => null, 'designation' => 'Main-d’œuvre gravure', 'quantite' => '1.5', 'prix_unitaire' => 4000, 'remise' => '0']], [['mode' => 'especes', 'montant' => 6000]]));

        $this->assertSame(6000, $vente->total_ttc);
        $this->assertSame(0, $vente->total_tva);
        $this->assertTrue($vente->lignes->first()->libre);
        $this->assertNull($vente->lignes->first()->produit_id);
    }
}
