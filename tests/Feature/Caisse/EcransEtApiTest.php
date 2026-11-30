<?php

namespace Tests\Feature\Caisse;

use App\Mail\RecuCaisseMail;
use App\Models\Caisse\Caissier;
use App\Models\Caisse\Session;
use App\Models\Caisse\Vente;
use App\Models\Crm\Client;
use App\Models\User;
use App\Services\Caisse\CashSessionService;
use App\Services\Caisse\PinService;
use App\Exceptions\Caisse\CaisseException;
use Illuminate\Support\Facades\Mail;

class EcransEtApiTest extends CaisseTestCase
{
    private function uneVente(?array $client = null): Vente
    {
        $session = Session::where('statut', 'ouverte')->first() ?? $this->ouvrirCaisse();
        [$vente] = $this->valider($this->charge($session, [$this->ligne($this->produit())], [['mode' => 'especes', 'montant' => 11800]], ['client' => $client]));

        return $vente;
    }

    public function test_tous_les_ecrans_de_la_caisse_s_affichent(): void
    {
        $vente = $this->uneVente();
        $z = app(CashSessionService::class)->cloturer($vente->session, $this->caissier, 21800, null);
        $this->ouvrirCaisse();
        $this->actingAs($this->caissier);

        foreach ([
            'admin.caisse.dashboard', 'admin.caisse.ventes.index', 'admin.caisse.sessions.index', 'admin.caisse.mouvements.index', 'admin.caisse.parametres.edit', 'admin.caisse.pos',
        ] as $route) {
            $this->get(route($route))->assertOk();
        }
        $this->get(route('admin.caisse.ventes.show', $vente))->assertOk()->assertSee($vente->ticket_numero);
        $this->get(route('admin.caisse.sessions.show', $z))->assertOk()->assertSee($z->numero_z);
        $this->get(route('admin.caisse.dashboard', ['periode' => '30']))->assertOk();
        $this->get(route('admin.caisse.ventes.index', ['q' => 'TK-', 'etat' => 'valide', 'mode' => 'especes']))->assertOk()->assertSee($vente->ticket_numero);
        $this->get(route('admin.caisse.sessions.pdf', $z))->assertOk()->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_le_ticket_thermique_est_non_fiscal_et_la_reimpression_porte_la_mention_duplicata(): void
    {
        $vente = $this->uneVente();
        $this->actingAs($this->caissier);

        $html = $this->get(route('admin.caisse.ventes.ticket', $vente))->assertOk()->getContent();
        $this->assertStringContainsString('Ticket de caisse — non fiscal', $html);
        $this->assertStringContainsString($vente->ticket_numero, $html);
        $this->assertStringContainsString($vente->document->numero, $html);
        $this->assertStringContainsString('size: 80mm auto', $html);
        $this->assertStringContainsString('Pro forma', $html);
        $this->assertStringNotContainsString('DUPLICATA', $html);

        $dupli = $this->get(route('admin.caisse.ventes.ticket', ['vente' => $vente, 'duplicata' => 1]))->assertOk()->getContent();
        $this->assertStringContainsString('DUPLICATA', $dupli);
        $this->assertDatabaseHas('caisse_journal', ['action' => 'reimpression', 'cible_id' => $vente->id]);

        $this->pv('atelier')->update(['format_ticket' => '58']);
        $this->assertStringContainsString('size: 58mm auto', $this->get(route('admin.caisse.ventes.ticket', $vente))->getContent());

        // Un code MECeF saisi sur la facture (jamais inventé par le module) remplace la mention « non fiscal ».
        \DB::table('fact_documents')->where('id', $vente->document_id)->update(['mecef_code' => 'ABCD-1234', 'mecef_nim' => 'NIM-9']);
        $mecef = $this->get(route('admin.caisse.ventes.ticket', $vente))->getContent();
        $this->assertStringContainsString('ABCD-1234', $mecef);
        $this->assertStringNotContainsString('non fiscal', $mecef);
    }

    public function test_recu_pdf_facture_pdf_whatsapp_et_email(): void
    {
        $vente = $this->uneVente(['nom' => 'Awa Test', 'telephone' => '+229 01 00 00 00 09']);
        $this->actingAs($this->caissier);

        $this->get(route('admin.caisse.ventes.recu', $vente))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->get(route('admin.caisse.ventes.recu', ['vente' => $vente, 'papier' => 'A4']))->assertOk();
        $this->get(route('admin.caisse.ventes.facture', $vente))->assertOk()->assertHeader('Content-Type', 'application/pdf');

        $wa = $this->post(route('admin.caisse.ventes.whatsapp', $vente), ['telephone' => '+229 97 00 00 01'])->assertRedirect();
        $url = $wa->headers->get('Location');
        $this->assertStringStartsWith('https://wa.me/22997000001?text=', $url);
        $texte = urldecode(substr($url, strlen('https://wa.me/22997000001?text=')));
        $this->assertStringContainsString($vente->ticket_numero, $texte);
        $this->assertStringContainsString('/document/' . $vente->document->jeton, $texte);
        $this->assertStringContainsString('signature=', $texte);                       // lien signé vers la facture

        $mail = new RecuCaisseMail($vente->load('document', 'lignes', 'paiements', 'pointVente'), 'https://exemple.test/lien');
        $this->assertStringContainsString('Merci pour votre achat', $mail->render());
        $this->assertStringContainsString(e(\App\Support\Facturation\ProForma::MENTION), $mail->render());

        $recu = view('caisse.recu-pdf', app(\App\Services\Caisse\ReceiptRenderer::class)->donnees($vente))->render();
        $this->assertStringContainsString(e(\App\Support\Facturation\ProForma::MENTION), $recu);
        $this->assertStringContainsString('Facture pro forma ' . $vente->document->numero, $recu);
        $this->assertStringContainsString('Acquittée', $recu);

        Mail::fake();
        $this->post(route('admin.caisse.ventes.email', $vente), ['email' => 'awa@exemple.test'])->assertRedirect()->assertSessionHas('success');
        Mail::assertQueued(RecuCaisseMail::class, fn ($m) => $m->hasTo('awa@exemple.test'));
        $this->post(route('admin.caisse.ventes.email', $vente), ['email' => 'pas-un-email'])->assertSessionHasErrors('email');
    }

    public function test_les_exports_csv_neutralisent_les_formules(): void
    {
        $session = $this->ouvrirCaisse();
        $this->valider($this->charge($session, [$this->ligne($this->produit())], [['mode' => 'especes', 'montant' => 11800]], ['client' => ['nom' => '=HYPERLINK("http://x.test";"clic")', 'telephone' => '+229 01 00 00 00 08']]));
        $this->actingAs($this->caissier);

        $csv = $this->get(route('admin.caisse.ventes.export'))->assertOk()->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString("'=HYPERLINK(", $csv);
        $this->assertStringNotContainsString(";=HYPERLINK", $csv);
        $this->assertStringContainsString('Ticket;"Facture pro forma";Date', $csv);

        $z = app(CashSessionService::class)->cloturer($session, $this->caissier, 20000, null);
        $this->assertStringContainsString("'=HYPERLINK(", $this->get(route('admin.caisse.sessions.csv', $z))->streamedContent());
        $sessions = $this->get(route('admin.caisse.sessions.export'))->assertOk()->streamedContent();
        $this->assertStringContainsString($z->numero_z, $sessions);
        $this->assertStringContainsString(';-1800;', $sessions);                       // écart négatif conservé comme nombre
    }

    public function test_autorisation_visiteur_non_admin_et_permissions_manquantes(): void
    {
        $vente = $this->uneVente();
        $routes = [
            ['get', route('admin.caisse.dashboard'), 'caisse-rapports'],
            ['get', route('admin.caisse.pos'), 'caisse-vendre'],
            ['get', route('admin.caisse.ventes.index'), 'caisse-voir'],
            ['get', route('admin.caisse.ventes.show', $vente), 'caisse-voir'],
            ['get', route('admin.caisse.ventes.ticket', $vente), 'caisse-voir'],
            ['get', route('admin.caisse.sessions.index'), 'caisse-rapports'],
            ['get', route('admin.caisse.mouvements.index'), 'caisse-voir'],
            ['get', route('admin.caisse.parametres.edit'), 'caisse-parametres'],
            ['put', route('admin.caisse.parametres.update'), 'caisse-parametres'],
            ['get', route('admin.caisse.api.catalogue'), 'caisse-vendre'],
            ['post', route('admin.caisse.api.ventes.sync'), 'caisse-vendre'],
            ['post', route('admin.caisse.api.sessions.cloturer', Session::first()), 'caisse-cloturer'],
            ['post', route('admin.caisse.ventes.retour', $vente), 'caisse-retour'],
            ['get', route('admin.caisse.ventes.export'), 'caisse-rapports'],
        ];

        foreach ($routes as [$methode, $url]) {
            auth()->logout();
            $this->{$methode}($url)->assertRedirect(route('login'));                   // visiteur : connexion demandée
        }
        $boutique = User::forceCreate(['name' => 'Client', 'email' => 'client@exemple.test', 'password' => bcrypt('x'), 'is_admin' => 0]);
        foreach ($routes as [$methode, $url]) {
            $this->actingAs($boutique)->{$methode}($url)->assertRedirect(route('front'));
        }
        $sansRien = $this->adminAvec(['product-list']);
        foreach ($routes as [$methode, $url, $permission]) {
            $this->actingAs($sansRien)->json($methode, $url)->assertForbidden();
        }
        // Une permission ne donne accès qu'à ses propres routes.
        $lecteur = $this->adminAvec(['caisse-voir']);
        $this->actingAs($lecteur)->get(route('admin.caisse.ventes.index'))->assertOk();
        $this->actingAs($lecteur)->getJson(route('admin.caisse.sessions.index'))->assertForbidden();
        $this->actingAs($lecteur)->getJson(route('admin.caisse.pos'))->assertForbidden();
    }

    public function test_toutes_les_routes_privees_de_la_caisse_exigent_auth_admin_et_permission(): void
    {
        $publiques = ['admin.caisse.sw', 'admin.caisse.manifest', 'admin.caisse.hors-ligne', 'admin.caisse.api.reauth'];
        $routes = collect(\Illuminate\Support\Facades\Route::getRoutes()->getRoutes())->filter(fn ($r) => str_starts_with((string) $r->getName(), 'admin.caisse.'));
        $this->assertGreaterThan(25, $routes->count());

        foreach ($routes as $route) {
            $middleware = $route->gatherMiddleware();
            $this->assertContains('web', $middleware, $route->getName());               // jeton CSRF et session
            if (in_array($route->getName(), $publiques, true)) {
                continue;
            }
            $this->assertContains('auth', $middleware, $route->getName());
            $this->assertContains('is_admin', $middleware, $route->getName());
            $this->assertNotEmpty(preg_grep('/^permission:caisse-/', $middleware), $route->getName() . ' sans permission');
        }
        $this->assertContains('throttle:caisse-sync', \Illuminate\Support\Facades\Route::getRoutes()->getByName('admin.caisse.api.ventes.sync')->gatherMiddleware());
        $this->assertContains('throttle:caisse-reauth', \Illuminate\Support\Facades\Route::getRoutes()->getByName('admin.caisse.api.reauth')->gatherMiddleware());
    }

    public function test_api_catalogue_etag_differentiel_et_donnees_minimales(): void
    {
        $session = $this->ouvrirCaisse();
        $suivi = $this->produit(5000, 'Porte-clés');
        $this->produit(20000, 'Enseigne');
        $this->articleSuivi($suivi, '4');
        Client::create(['nom' => 'Awa Test', 'telephone' => '+229 01 00 00 00 09', 'email' => 'secret@exemple.test', 'notes' => 'note privée', 'source' => 'site', 'statut' => 'actif']);
        $this->actingAs($this->caissier);

        $url = route('admin.caisse.api.catalogue', ['pv' => $session->point_vente_id]);
        $r = $this->getJson($url)->assertOk();
        $etag = $r->headers->get('ETag');
        $this->assertNotEmpty($etag);
        $this->assertCount(2, $r->json('produits'));
        $this->assertTrue($r->json('complet'));
        $p = collect($r->json('produits'))->firstWhere('nom', 'Porte-clés');
        $this->assertSame(['id', 'nom', 'prix', 'prix_depuis', 'image', 'categorie', 'reference', 'suivi', 'stock'], array_keys($p));
        $this->assertEquals([5000, true, 4], [$p['prix'], $p['suivi'], $p['stock']]);

        $this->getJson($url, ['If-None-Match' => $etag])->assertStatus(304);                       // inchangé : 304 sans corps
        $this->produit(100, 'Nouveau');
        $this->assertNotSame($etag, $this->getJson($url)->headers->get('ETag'));                    // un nouveau produit change l'empreinte

        $depuis = $this->getJson($url . '&updated_since=' . urlencode(now()->addMinute()->toIso8601String()))->assertOk();
        $this->assertFalse($depuis->json('complet'));
        $this->assertCount(0, $depuis->json('produits'));
        $this->assertCount(3, $depuis->json('ids'));

        $parametres = $this->getJson(route('admin.caisse.api.parametres'))->assertOk()->json();
        $this->assertSame(['active' => true, 'taux' => '18'], array_intersect_key($parametres['tva'], ['active' => 1, 'taux' => 1]));
        $this->assertSame(['especes', 'mobile_money', 'carte', 'virement', 'cheque'], array_column($parametres['modes'], 'code'));

        $clients = $this->getJson(route('admin.caisse.api.clients'))->assertOk();
        $this->assertSame(['id', 'nom', 'telephone'], array_keys($clients->json('clients.0')));      // ni e-mail ni notes
        $this->assertStringNotContainsString('secret@exemple.test', $clients->getContent());
        $this->assertStringNotContainsString('note privée', $clients->getContent());
        $this->getJson(route('admin.caisse.api.clients', ['q' => 'awa']))->assertOk()->assertJsonCount(1, 'clients');
    }

    public function test_ouverture_et_cloture_par_l_api_avec_le_resume_sans_les_especes_attendues(): void
    {
        $this->actingAs($this->caissier);
        $pv = $this->pv('boutique');

        $this->postJson(route('admin.caisse.api.sessions.ouvrir'), ['point_vente_id' => $pv->id, 'fond_caisse' => -5])->assertStatus(422);
        $session = $this->postJson(route('admin.caisse.api.sessions.ouvrir'), ['point_vente_id' => $pv->id, 'fond_caisse' => 5000])->assertCreated()->json('session');
        $this->postJson(route('admin.caisse.api.sessions.ouvrir'), ['point_vente_id' => $pv->id, 'fond_caisse' => 0])->assertStatus(422);

        $etat = $this->getJson(route('admin.caisse.api.etat'))->assertOk();
        $rapport = collect($etat->json('points_vente'))->firstWhere('id', $pv->id)['session']['rapport'];
        $this->assertSame(5000, $rapport['fond_caisse']);
        $this->assertArrayNotHasKey('especes_theoriques', $rapport);

        $this->postJson(route('admin.caisse.api.sessions.cloturer', $session['id']), ['especes_comptees' => 5000, 'en_attente' => 1])->assertStatus(422);
        $cloture = $this->postJson(route('admin.caisse.api.sessions.cloturer', $session['id']), ['especes_comptees' => 5000, 'en_attente' => 0])->assertOk();
        $this->assertSame(0, $cloture->json('ecart'));
        $this->postJson(route('admin.caisse.api.sessions.cloturer', $session['id']), ['especes_comptees' => 5000])->assertForbidden();   // déjà clôturée (policy)
    }

    public function test_mouvement_de_caisse_par_l_api_avec_motif_obligatoire(): void
    {
        $session = $this->ouvrirCaisse();
        $this->actingAs($this->caissier);
        $url = route('admin.caisse.api.mouvements.store', $session);

        $this->postJson($url, ['type' => 'depense', 'montant' => 1500])->assertStatus(422)->assertJsonValidationErrors('motif');
        $this->postJson($url, ['type' => 'depense', 'montant' => 1500, 'motif' => 'Achat de colle', 'justificatif' => 'REC-12'])->assertCreated();
        $this->assertDatabaseHas('caisse_mouvements', ['session_id' => $session->id, 'type' => 'depense', 'montant' => 1500, 'justificatif' => 'REC-12']);
        $this->assertDatabaseHas('caisse_journal', ['action' => 'depense', 'cible_id' => $session->id]);

        $autre = $this->adminAvec(['caisse-vendre']);                               // pas le caissier de cette session
        $this->actingAs($autre)->postJson($url, ['type' => 'depot', 'montant' => 100, 'motif' => 'x'])->assertForbidden();
    }

    public function test_le_code_pin_est_hache_et_limite_les_essais(): void
    {
        $pins = app(PinService::class);
        $this->assertFalse($pins->possede($this->caissier));
        try {
            $pins->definir($this->caissier, '12');
            $this->fail('PIN trop court accepté.');
        } catch (CaisseException) {
            $this->addToAssertionCount(1);
        }
        $pins->definir($this->caissier, '4829');
        $this->assertNotSame('4829', Caissier::first()->pin_hash);
        $pins->verifier($this->caissier, '4829');

        for ($i = 0; $i < 4; $i++) {
            try {
                $pins->verifier($this->caissier, '0000');
            } catch (CaisseException $e) {
                $this->assertStringContainsString('incorrect', $e->getMessage());
            }
        }
        try {
            $pins->verifier($this->caissier, '0000');
        } catch (CaisseException $e) {
            $this->assertStringContainsString('Trop d’essais', $e->getMessage());
        }
        try {
            $pins->verifier($this->caissier, '4829');                                 // même le bon code est refusé pendant le blocage
            $this->fail('PIN accepté pendant le blocage.');
        } catch (CaisseException $e) {
            $this->assertStringContainsString('Trop d’essais', $e->getMessage());
        }
        $this->travel(6)->minutes();
        $pins->verifier($this->caissier, '4829');
        $this->assertDatabaseHas('caisse_journal', ['action' => 'pin_bloque']);
    }

    public function test_le_service_worker_le_manifeste_et_la_page_de_repli_restent_accessibles_hors_session(): void
    {
        $sw = $this->get(route('admin.caisse.sw'))->assertOk();
        $this->assertStringContainsString('application/javascript', $sw->headers->get('Content-Type'));
        $this->assertSame('/admin/caisse/', $sw->headers->get('Service-Worker-Allowed'));
        $js = $sw->getContent();
        $this->assertDoesNotMatchRegularExpression('/__(VERSION|COQUE|REPLI)__/', $js);
        $this->assertStringContainsString('/backend/js/caisse/pos.js', $js);
        preg_match('/var COQUE = (\[.*?\]);/s', $js, $coque);
        $this->assertStringNotContainsString('/api/', $coque[1]);                    // aucune réponse d'API dans la coque mise en cache
        $this->get(route('admin.caisse.manifest'))->assertOk()->assertJsonPath('scope', '/admin/caisse/');
        $this->get(route('admin.caisse.hors-ligne'))->assertOk()->assertSee('Caisse hors ligne');
    }

    public function test_la_reauthentification_conserve_le_poste_et_refuse_les_comptes_sans_droit(): void
    {
        $this->postJson(route('admin.caisse.api.reauth'), ['email' => $this->caissier->email, 'password' => 'mauvais'])->assertStatus(422);
        $ok = $this->postJson(route('admin.caisse.api.reauth'), ['email' => $this->caissier->email, 'password' => 'secret-test'])->assertOk();
        $this->assertSame($this->caissier->id, $ok->json('utilisateur.id'));
        $this->assertNotEmpty($ok->json('jeton'));

        auth()->logout();
        $limite = $this->adminAvec(['caisse-voir']);
        $this->postJson(route('admin.caisse.api.reauth'), ['email' => $limite->email, 'password' => 'secret-test'])->assertStatus(422);
    }
}
