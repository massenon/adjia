<?php

namespace Tests\Feature\Crm;

use App\Models\Crm\Opportunite;
use App\Models\Crm\Relance;

class PipelineRelanceTest extends CrmTestCase
{
    public function test_creation_d_opportunite_avec_probabilite_par_defaut()
    {
        $client = $this->client(['statut' => 'prospect']);
        $this->actingAs($this->superAdmin());

        $this->postJson(route('admin.crm.opportunites.store'), [
            'client_id' => $client->id, 'titre' => 'Devis clim', 'montant' => 250000, 'etape' => 'devis_envoye',
        ])->assertCreated();

        $this->assertDatabaseHas('crm_opportunites', ['client_id' => $client->id, 'probabilite' => 40, 'cloture_le' => null]);
    }

    public function test_changement_d_etape_met_a_jour_totaux_valeur_client_et_statut()
    {
        $client = $this->client(['statut' => 'prospect']);
        $opp = Opportunite::factory()->create(['client_id' => $client->id, 'etape' => 'nouveau', 'montant' => 100000, 'probabilite' => 20, 'cloture_le' => null]);
        Opportunite::factory()->create(['client_id' => $client->id, 'etape' => 'nouveau', 'montant' => 50000, 'probabilite' => 20, 'cloture_le' => null]);
        $this->actingAs($this->superAdmin());

        $reponse = $this->patchJson(route('admin.crm.opportunites.etape', $opp), ['etape' => 'gagne'])->assertOk();

        $reponse->assertJsonPath('probabilite', 100)
            ->assertJsonPath('totaux.gagne.total', 100000)
            ->assertJsonPath('totaux.nouveau.total', 50000)
            ->assertJsonPath('totaux.nouveau.nombre', 1);
        $this->assertNotNull($opp->fresh()->cloture_le);
        $this->assertSame(100000, $client->fresh()->valeur_totale);
        $this->assertSame('actif', $client->fresh()->statut);

        $this->patchJson(route('admin.crm.opportunites.etape', $opp), ['etape' => 'nouveau'])->assertOk();
        $this->assertNull($opp->fresh()->cloture_le);
        $this->assertSame(0, $client->fresh()->valeur_totale);
    }

    public function test_etape_invalide_refusee()
    {
        $opp = Opportunite::factory()->create();
        $this->actingAs($this->superAdmin());

        $this->patchJson(route('admin.crm.opportunites.etape', $opp), ['etape' => 'inconnue'])
            ->assertStatus(422)->assertJsonValidationErrors(['etape']);
    }

    public function test_pipeline_et_liste_s_affichent_sans_requetes_n_plus_un()
    {
        Opportunite::factory()->count(12)->create();
        $this->actingAs($this->superAdmin());

        \DB::enableQueryLog();
        $this->get(route('admin.crm.opportunites.index'))->assertOk()->assertSee('Pipeline');
        $this->assertLessThan(40, count(\DB::getQueryLog()));
        $this->get(route('admin.crm.opportunites.index', ['vue' => 'liste', 'etape' => 'gagne']))->assertOk();
    }

    public function test_marquer_une_relance_faite_enregistre_une_interaction_une_seule_fois()
    {
        $admin = $this->superAdmin();
        $client = $this->client(['derniere_interaction_at' => null]);
        $relance = Relance::factory()->create(['client_id' => $client->id, 'canal' => 'whatsapp', 'echeance' => now()->subDay(), 'message' => 'Bonjour']);
        $this->actingAs($admin);

        $this->postJson(route('admin.crm.relances.fait', $relance))->assertOk();
        $this->postJson(route('admin.crm.relances.fait', $relance))->assertOk()->assertJsonPath('message', 'Cette relance est déjà traitée.');

        $this->assertSame('fait', $relance->fresh()->statut);
        $this->assertDatabaseCount('crm_interactions', 1);
        $this->assertDatabaseHas('crm_interactions', ['client_id' => $client->id, 'type' => 'whatsapp', 'auteur_id' => $admin->id]);
        $this->assertNotNull($client->fresh()->derniere_interaction_at);
    }

    public function test_liste_des_relances_en_retard_avec_liens_whatsapp_et_appel()
    {
        $client = $this->client(['nom' => 'Relancé', 'telephone' => '+22901000050', 'whatsapp' => '+22901000051']);
        Relance::factory()->create(['client_id' => $client->id, 'echeance' => now()->subDays(2), 'message' => 'Message perso']);
        Relance::factory()->create(['client_id' => $client->id, 'echeance' => now()->addDays(5)]);
        $this->actingAs($this->superAdmin());

        $this->get(route('admin.crm.relances.index'))->assertOk()
            ->assertSee('Relancé')->assertSee('En retard')
            ->assertSee('https://wa.me/22901000051?text=' . rawurlencode('Message perso'), false)
            ->assertSee('tel:+22901000050', false);
        $vue = $this->capturerVue('admin.pages.crm.relances.index');
        $this->get(route('admin.crm.relances.index'));
        $this->assertSame(1, $vue['relances']->total());
        $this->get(route('admin.crm.relances.index', ['filtre' => 'a_venir']));
        $this->assertSame(1, $vue['relances']->total());
    }

    public function test_planifier_une_relance_valide_le_client_et_l_opportunite()
    {
        $client = $this->client();
        $autre = Opportunite::factory()->create();
        $this->actingAs($this->superAdmin());

        $this->postJson(route('admin.crm.relances.store'), ['client_id' => $client->id, 'canal' => 'appel', 'echeance' => '2026-12-01T09:00'])
            ->assertCreated();
        $this->postJson(route('admin.crm.relances.store'), ['client_id' => $client->id, 'canal' => 'appel', 'echeance' => '2026-12-01T09:00', 'opportunite_id' => $autre->id])
            ->assertStatus(422)->assertJsonValidationErrors(['opportunite_id']);
        $this->postJson(route('admin.crm.relances.store'), ['client_id' => 999999, 'canal' => 'sms', 'echeance' => 'demain'])
            ->assertStatus(422)->assertJsonValidationErrors(['client_id', 'canal', 'echeance']);
    }

    public function test_tableau_de_bord_calcule_les_indicateurs()
    {
        $client = $this->client();
        Opportunite::factory()->create(['client_id' => $client->id, 'etape' => 'gagne', 'montant' => 100, 'cloture_le' => now()]);
        Opportunite::factory()->create(['client_id' => $client->id, 'etape' => 'perdu', 'montant' => 100, 'cloture_le' => now()]);
        Opportunite::factory()->create(['client_id' => $client->id, 'etape' => 'negociation', 'montant' => 200000, 'probabilite' => 50, 'cloture_le' => null]);
        Relance::factory()->create(['client_id' => $client->id, 'echeance' => now()->subDay()]);
        $this->actingAs($this->superAdmin());

        $vue = $this->capturerVue('admin.pages.crm.dashboard');
        $this->get(route('admin.crm.dashboard'))->assertOk()->assertSee('chart.js@4.4.1', false);
        $stats = $vue['stats'];

        $this->assertSame(50.0, (float) $stats['taux_conversion']);
        $this->assertSame(200000, $stats['pipeline_total']);
        $this->assertSame(100000, $stats['pipeline_pondere']);
        $this->assertSame(1, $stats['relances_en_retard']);
        $this->assertSame(1, $stats['nouveaux_clients']);
    }
}
