<?php

namespace Tests\Feature\Crm;

use App\Models\Crm\Client;

class ClientCrudTest extends CrmTestCase
{
    public function test_creation_normalise_les_donnees_et_repond_201()
    {
        $this->actingAs($this->superAdmin());

        $this->postJson(route('admin.crm.clients.store'), $this->donneesClient([
            'email' => 'AWA@Exemple.TEST', 'etiquettes' => 'vip, devis, vip', 'consentement_newsletter' => '1',
        ]))->assertCreated()->assertJsonPath('message', 'Client créé avec succès.');

        $client = Client::firstOrFail();
        $this->assertSame('+2290100000001', $client->telephone);
        $this->assertSame('awa@exemple.test', $client->email);
        $this->assertSame(['vip', 'devis'], $client->etiquettes);
        $this->assertTrue($client->consentement_newsletter);
    }

    public function test_validation_serveur_en_francais_avec_erreurs_par_champ()
    {
        $this->actingAs($this->superAdmin());

        $this->postJson(route('admin.crm.clients.store'), ['nom' => '', 'email' => 'pas-un-email', 'statut' => 'inconnu', 'source' => 'site'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['nom', 'email', 'statut'])
            ->assertJsonPath('errors.nom.0', 'Le champ « nom » est obligatoire.');

        $this->assertDatabaseCount('crm_clients', 0);
    }

    public function test_doublon_de_telephone_ou_email_refuse_mais_ignore_le_client_modifie()
    {
        $existant = $this->client(['telephone' => '+2290100000001', 'email' => 'a@exemple.test']);
        $this->actingAs($this->superAdmin());

        $this->postJson(route('admin.crm.clients.store'), $this->donneesClient(['telephone' => '0100000001', 'email' => 'a@exemple.test']))
            ->assertStatus(422)->assertJsonValidationErrors(['email']);

        $this->putJson(route('admin.crm.clients.update', $existant), $this->donneesClient(['telephone' => '+2290100000001', 'email' => 'a@exemple.test', 'nom' => 'Renommé']))
            ->assertOk();
        $this->assertSame('Renommé', $existant->fresh()->nom);
    }

    public function test_consultation_renvoie_les_champs_et_l_historique_echappe()
    {
        $client = $this->client(['nom' => 'Client <b>gras</b>']);
        $client->interactions()->create(['type' => 'note', 'resume' => '<script>alert(1)</script>', 'date_interaction' => now()]);
        $this->actingAs($this->superAdmin());

        $reponse = $this->getJson(route('admin.crm.clients.show', $client))->assertOk();
        $reponse->assertJsonPath('client.nom', 'Client <b>gras</b>');
        $this->assertStringNotContainsString('<script>', $reponse->json('html'));
        $this->assertStringContainsString('&lt;script&gt;', $reponse->json('html'));
    }

    public function test_suppression_douce()
    {
        $client = $this->client();
        $this->actingAs($this->superAdmin());

        $this->deleteJson(route('admin.crm.clients.destroy', $client))->assertOk();

        $this->assertSoftDeleted('crm_clients', ['id' => $client->id]);
        $this->getJson(route('admin.crm.clients.show', $client->id))->assertNotFound();
    }

    public function test_enregistrer_une_interaction_met_a_jour_la_derniere_interaction()
    {
        $client = $this->client(['derniere_interaction_at' => null]);
        $this->actingAs($this->superAdmin());

        $this->postJson(route('admin.crm.clients.interactions.store', $client), ['type' => 'appel', 'resume' => 'Appel de suivi'])
            ->assertCreated();

        $this->assertNotNull($client->fresh()->derniere_interaction_at);
        $this->assertDatabaseHas('crm_interactions', ['client_id' => $client->id, 'type' => 'appel']);
    }

    public function test_la_page_liste_s_affiche_avec_liens_tel_et_whatsapp()
    {
        $this->client(['nom' => 'Zoé Liste', 'telephone' => '+22901000000', 'whatsapp' => null]);
        $this->actingAs($this->superAdmin());

        $this->get(route('admin.crm.clients.index'))
            ->assertOk()
            ->assertSee('Zoé Liste')
            ->assertSee('tel:+22901000000', false)
            ->assertSee('https://wa.me/22901000000?text=', false);
    }
}
