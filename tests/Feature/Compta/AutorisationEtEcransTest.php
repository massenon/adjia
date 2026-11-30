<?php

namespace Tests\Feature\Compta;

use App\Http\Middleware\VerifyCsrfToken;
use App\Models\Compta\Compte;
use App\Models\Compta\Ecriture;
use App\Models\Compta\Exercice;
use App\Models\Compta\Journal;
use App\Models\Compta\Periode;
use App\Models\Compta\Rapprochement;
use App\Services\Compta\AccountMapping;
use App\Support\Admin\Menu;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

class AutorisationEtEcransTest extends ComptaTestCase
{
    /** @return array<int, array{0: string, 1: string, 2: array}> toutes les routes à paramètres du module */
    private function routes(): array
    {
        $this->exercice();
        $brouillon = $this->brouillon();
        $validee = $this->valide();
        $rapprochement = app(\App\Services\Compta\BankReconciliationService::class)->creer(Compte::where('code', '521')->first(), today()->toDateString(), 0, null, null);
        $depense = app(\App\Services\Compta\DepenseService::class)->enregistrer(['date_depense' => today()->toDateString(), 'libelle' => 'X', 'compte_id' => Compte::where('code', '6226')->value('id'), 'montant_ttc' => 100, 'mode' => 'especes'], null, null)['depense'];
        $lettrage = \App\Models\Compta\Lettrage::create(['compte_id' => Compte::where('code', '4111')->value('id'), 'tiers_cle' => 'client:1', 'lettre' => 'A']);

        return [
            ['get', 'admin.compta.dashboard', []], ['get', 'admin.compta.plan.index', []], ['post', 'admin.compta.plan.store', []],
            ['post', 'admin.compta.plan.activation', [Compte::first()]],
            ['get', 'admin.compta.ecritures.index', []], ['get', 'admin.compta.ecritures.create', []], ['post', 'admin.compta.ecritures.store', []],
            ['post', 'admin.compta.ecritures.valider_masse', []], ['get', 'admin.compta.ecritures.show', [$validee]], ['get', 'admin.compta.ecritures.edit', [$brouillon]],
            ['put', 'admin.compta.ecritures.update', [$brouillon]], ['delete', 'admin.compta.ecritures.destroy', [$brouillon]],
            ['post', 'admin.compta.ecritures.valider', [$brouillon]], ['post', 'admin.compta.ecritures.extourner', [$validee]],
            ['get', 'admin.compta.lettrage.index', []], ['post', 'admin.compta.lettrage.store', []], ['delete', 'admin.compta.lettrage.destroy', [$lettrage]],
            ['get', 'admin.compta.rapprochements.index', []], ['post', 'admin.compta.rapprochements.store', []], ['get', 'admin.compta.rapprochements.modele', []],
            ['get', 'admin.compta.rapprochements.show', [$rapprochement]], ['post', 'admin.compta.rapprochements.import', [$rapprochement]], ['post', 'admin.compta.rapprochements.pointer', [$rapprochement]],
            ['post', 'admin.compta.rapprochements.depointer', [$rapprochement]], ['post', 'admin.compta.rapprochements.auto', [$rapprochement]], ['post', 'admin.compta.rapprochements.valider', [$rapprochement]],
            ['get', 'admin.compta.depenses.index', []], ['post', 'admin.compta.depenses.store', []], ['get', 'admin.compta.depenses.justificatif', [$depense]], ['post', 'admin.compta.reglements.store', []],
            ['get', 'admin.compta.exercices.index', []], ['post', 'admin.compta.exercices.store', []], ['post', 'admin.compta.exercices.cloturer', [Exercice::first()]], ['post', 'admin.compta.periodes.verrou', [Periode::first()]],
            ['get', 'admin.compta.rapports.index', []], ['get', 'admin.compta.rapports.fec', []], ['get', 'admin.compta.rapports.show', ['balance']], ['get', 'admin.compta.rapports.export', ['balance', 'csv']],
            ['get', 'admin.compta.parametres.edit', []], ['put', 'admin.compta.parametres.update', []],
            ['get', 'admin.compta.recherche.comptes', []], ['get', 'admin.compta.recherche.tiers', []],
        ];
    }

    public function test_visiteur_anonyme_redirige_vers_la_connexion_et_non_admin_vers_le_site()
    {
        $routes = $this->routes();
        foreach ($routes as [$methode, $nom, $params]) {
            $this->{$methode}(route($nom, $params))->assertRedirect(route('login'));
        }
        $this->actingAs($this->creerUtilisateur(0));
        foreach ($routes as [$methode, $nom, $params]) {
            $this->{$methode}(route($nom, $params))->assertRedirect(route('front'));
        }
        $this->assertSame(1, Ecriture::where('statut', 'brouillon')->count());
    }

    public function test_admin_sans_permission_comptabilite_recoit_403_partout()
    {
        $routes = $this->routes();
        $this->actingAs($this->adminAvec(['product-list']));

        foreach ($routes as [$methode, $nom, $params]) {
            $this->json($methode, route($nom, $params))->assertForbidden();
        }
        $this->assertSame(1, Ecriture::where('statut', 'brouillon')->count());
    }

    public function test_les_six_permissions_sont_distinctes()
    {
        $brouillon = $this->brouillon();
        $validee = $this->valide();

        $this->actingAs($this->adminAvec(['compta-voir']));
        $this->get(route('admin.compta.ecritures.index'))->assertOk();
        $this->get(route('admin.compta.ecritures.show', $validee))->assertOk();
        $this->getJson(route('admin.compta.ecritures.create'))->assertForbidden();
        $this->postJson(route('admin.compta.ecritures.valider', $brouillon))->assertForbidden();
        $this->postJson(route('admin.compta.exercices.store'), [])->assertForbidden();
        $this->getJson(route('admin.compta.rapports.export', ['balance', 'csv']))->assertForbidden();
        $this->getJson(route('admin.compta.parametres.edit'))->assertForbidden();
        $this->assertSame('brouillon', $brouillon->fresh()->statut);

        $this->actingAs($this->adminAvec(['compta-voir', 'compta-exporter']));
        $this->get(route('admin.compta.rapports.export', ['balance', 'csv']))->assertOk();
        $this->actingAs($this->adminAvec(['compta-voir', 'compta-saisir']));
        $this->get(route('admin.compta.ecritures.create'))->assertOk();
        $this->postJson(route('admin.compta.ecritures.valider', $brouillon))->assertForbidden();
        $this->actingAs($this->adminAvec(['compta-voir', 'compta-valider']));
        $this->postJson(route('admin.compta.ecritures.valider', $brouillon))->assertRedirect();
        $this->assertSame('validee', $brouillon->fresh()->statut);
    }

    public function test_la_policy_refuse_la_modification_d_une_ecriture_validee_meme_avec_la_permission()
    {
        $validee = $this->valide();
        $this->actingAs($this->adminCompta());

        $this->getJson(route('admin.compta.ecritures.edit', $validee))->assertForbidden();
        $this->putJson(route('admin.compta.ecritures.update', $validee), ['libelle' => 'X'])->assertForbidden();
        $this->deleteJson(route('admin.compta.ecritures.destroy', $validee))->assertForbidden();
        $this->postJson(route('admin.compta.ecritures.valider', $validee))->assertForbidden();
        $this->assertSame('Frais divers', $validee->fresh()->libelle);
    }

    public function test_toutes_les_routes_du_module_sont_protegees_par_auth_admin_permission_et_csrf()
    {
        $routes = collect(Route::getRoutes()->getRoutes())->filter(fn ($r) => str_starts_with((string) $r->getName(), 'admin.compta.'));
        $this->assertGreaterThan(40, $routes->count());

        foreach ($routes as $route) {
            $this->assertContains('auth', $route->middleware(), $route->getName());
            $this->assertContains('is_admin', $route->middleware(), $route->getName());
            $this->assertNotEmpty(preg_grep('/^permission:compta-/', $route->middleware()), $route->getName() . ' sans permission');
            if (array_diff($route->methods(), ['GET', 'HEAD']) !== []) {
                $this->assertContains(VerifyCsrfToken::class, app('router')->gatherRouteMiddleware($route), $route->getName());
            }
        }
    }

    public function test_le_menu_comptabilite_depend_des_permissions()
    {
        $menu = fn ($user) => collect((new Menu())->build($user, Request::create('/admin')))->firstWhere('id', 'comptabilite');

        $this->assertNull($menu($this->adminAvec(['product-list'])));
        $complet = $menu($this->adminCompta());
        $this->assertCount(9, $complet['items']);
        $this->assertCount(8, $menu($this->adminAvec(['compta-voir']))['items'], 'Les paramètres exigent compta-parametrer.');
    }

    public function test_les_ecrans_principaux_s_affichent_avec_la_mention_preliminaire()
    {
        $this->actingAs($this->adminCompta());
        $this->factureComptable();
        $this->exercice();

        foreach (['dashboard', 'plan.index', 'ecritures.index', 'ecritures.create', 'lettrage.index', 'rapprochements.index', 'depenses.index', 'exercices.index', 'rapports.index', 'parametres.edit'] as $nom) {
            $this->get(route('admin.compta.' . $nom))->assertOk();
        }
        $this->get(route('admin.compta.dashboard'))->assertSee('préliminaires', false)->assertSee('Créances clients')->assertSee('Générées depuis des factures pro forma')->assertSee('ne remplace pas la facture normalisée', false);
        $this->get(route('admin.compta.rapports.index'))->assertSee('factures pro forma', false);
        $this->get(route('admin.compta.plan.index', ['q' => 'Clients']))->assertSee('4111');
        $this->get(route('admin.compta.ecritures.show', Ecriture::first()))->assertOk();
        $this->get(route('admin.compta.rapprochements.show', Rapprochement::create(['compte_id' => Compte::where('code', '521')->value('id'), 'date_releve' => today(), 'solde_releve' => 0])))->assertOk();
    }

    public function test_saisie_manuelle_equilibree_validee_puis_extournee_via_l_interface()
    {
        $this->actingAs($this->adminCompta());
        $this->exercice();
        $journal = Journal::where('code', 'OD')->first();
        $donnees = [
            'journal_id' => $journal->id, 'date_ecriture' => today()->toDateString(), 'libelle' => 'Achat de petit matériel', 'piece' => 'B-12', 'action' => 'valider',
            'lignes' => [
                ['compte' => '6047 - Fournitures de bureau', 'debit' => '25000', 'credit' => ''],
                ['compte' => '5711', 'debit' => '', 'credit' => '25000'],
                ['compte' => '', 'debit' => '', 'credit' => ''],
            ],
        ];

        $this->post(route('admin.compta.ecritures.store'), $donnees)->assertSessionHasNoErrors();
        $ecriture = Ecriture::firstOrFail();
        $this->assertSame('validee', $ecriture->statut);
        $this->assertSame(2, $ecriture->lignes()->count(), 'Les lignes vides sont ignorées.');
        $this->assertSame(25000, $this->solde('6047'));

        $this->post(route('admin.compta.ecritures.extourner', $ecriture), ['motif' => 'erreur'])->assertSessionHasNoErrors();
        $this->assertSame(0, $this->solde('6047'));
        $this->postJson(route('admin.compta.ecritures.extourner', $ecriture->fresh()))->assertForbidden();
    }

    public function test_saisie_desequilibree_enregistree_en_brouillon_mais_pas_validee()
    {
        $this->actingAs($this->adminCompta());
        $this->exercice();
        $donnees = [
            'journal_id' => Journal::where('code', 'OD')->value('id'), 'date_ecriture' => today()->toDateString(), 'libelle' => 'Faux', 'action' => 'valider',
            'lignes' => [['compte' => '6047', 'debit' => '25000'], ['compte' => '5711', 'credit' => '24000']],
        ];

        $this->post(route('admin.compta.ecritures.store'), $donnees)->assertSessionHas('error');

        $this->assertSame('brouillon', Ecriture::firstOrFail()->statut);
        $this->post(route('admin.compta.ecritures.store'), ['lignes' => [['compte' => '6047', 'debit' => '1,5']]] + $donnees)->assertSessionHasErrors('lignes.0.debit');
    }

    public function test_validation_en_masse_via_l_interface()
    {
        $this->actingAs($this->adminCompta());
        $this->exercice();
        $a = $this->brouillon();
        $b = $this->brouillon(500);

        $this->post(route('admin.compta.ecritures.valider_masse'), ['ids' => [$a->id, $b->id]])->assertSessionHas('success');
        $this->assertSame(2, Ecriture::where('statut', 'validee')->count());
        $this->post(route('admin.compta.ecritures.valider_masse'), [])->assertSessionHasErrors('ids');
    }

    public function test_parametres_la_correspondance_n_accepte_que_des_comptes_du_plan()
    {
        $this->actingAs($this->adminCompta());
        $base = ['longueur_sequence' => 5, 'mapping' => ['paiement__especes' => '5711', 'vente__service' => '705']];

        $this->put(route('admin.compta.parametres.update'), $base)->assertSessionHasNoErrors();
        $this->assertSame('705', app(AccountMapping::class)->code('vente.service'));

        $this->put(route('admin.compta.parametres.update'), ['mapping' => ['vente__service' => '99999']] + $base)->assertSessionHasErrors('mapping.vente__service');
        $this->assertSame('705', app(AccountMapping::class)->code('vente.service'));

        // Le format du numéro suit le réglage ; la facture suivante utilise le compte choisi.
        $this->exercice();
        $this->assertMatchesRegularExpression('/^OD-\d{4}-00001$/', $this->valide()->numero);
        $facture = $this->factureComptable();
        $this->assertSame(100000, (int) Ecriture::where('source_id', $facture->id)->first()->lignes()->whereHas('compte', fn ($q) => $q->where('code', '705'))->value('credit'));
    }

    public function test_plan_creation_d_un_sous_compte_sous_un_compte_existant_et_desactivation()
    {
        $this->actingAs($this->adminCompta());

        $this->post(route('admin.compta.plan.store'), ['parent' => '4111', 'code' => '41111', 'libelle' => 'Clients fidèles'])->assertSessionHasNoErrors();
        $compte = Compte::where('code', '41111')->firstOrFail();
        $this->assertSame('utilisateur', $compte->source);
        $this->assertSame('client', $compte->type);
        $this->assertTrue($compte->lettrable);

        $this->post(route('admin.compta.plan.store'), ['parent' => '4111', 'code' => '51111', 'libelle' => 'x'])->assertSessionHasErrors('code');
        $this->post(route('admin.compta.plan.store'), ['parent' => '4999', 'code' => '49991', 'libelle' => 'x'])->assertSessionHasErrors('code');
        $this->post(route('admin.compta.plan.store'), ['parent' => '4111', 'code' => '4111', 'libelle' => 'x'])->assertSessionHasErrors('code');

        $this->post(route('admin.compta.plan.activation', $compte));
        $this->assertFalse($compte->fresh()->actif);
    }

    public function test_exercices_ouverture_verrouillage_et_cloture_via_l_interface()
    {
        $this->actingAs($this->adminCompta());
        $exercice = $this->exercice();
        $periode = Periode::where('exercice_id', $exercice->id)->first();

        $this->post(route('admin.compta.periodes.verrou', $periode))->assertSessionHas('success');
        $this->assertTrue($periode->fresh()->verrouillee);
        $this->post(route('admin.compta.exercices.store'), ['date_debut' => (today()->year + 1) . '-01-01', 'date_fin' => (today()->year + 1) . '-12-31'])->assertSessionHasErrors('date_debut');
        $this->post(route('admin.compta.exercices.cloturer', $exercice))->assertSessionHas('success');
        $this->assertSame('cloture', $exercice->fresh()->statut);
        $this->post(route('admin.compta.exercices.store'), ['date_debut' => (today()->year + 1) . '-01-01', 'date_fin' => (today()->year + 1) . '-12-31'])->assertSessionHasNoErrors();
        $this->assertSame(1, Exercice::where('statut', 'ouvert')->count());
    }

    public function test_recherches_json_de_comptes_et_de_tiers()
    {
        $this->actingAs($this->adminCompta());
        $client = $this->clientCompta('Entreprise Zébra');

        $this->getJson(route('admin.compta.recherche.comptes', ['q' => '4111']))->assertOk()->assertJsonPath('results.0.code', '4111');
        $this->getJson(route('admin.compta.recherche.comptes', ['q' => '41', 'classe' => 6]))->assertOk()->assertJsonCount(0, 'results');
        $this->getJson(route('admin.compta.recherche.tiers', ['q' => 'Zébra']))->assertOk()->assertJsonPath('results.0.id', $client->id);
    }
}
