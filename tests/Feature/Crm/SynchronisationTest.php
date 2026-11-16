<?php

namespace Tests\Feature\Crm;

use App\Models\Admin\Order;
use App\Models\Admin\Subscribe;
use App\Models\Crm\Client;

class SynchronisationTest extends CrmTestCase
{
    public function test_inscription_newsletter_cree_un_prospect_une_seule_fois()
    {
        Subscribe::create(['Subscribe' => 'Lecteur@Exemple.test']);
        Subscribe::create(['Subscribe' => 'lecteur@exemple.test']);

        $this->assertDatabaseCount('crm_clients', 1);
        $client = Client::first();
        $this->assertSame('lecteur@exemple.test', $client->email);
        $this->assertTrue($client->consentement_newsletter);
        $this->assertSame('site', $client->source);
    }

    public function test_abonne_deja_client_recoit_le_consentement_sans_doublon()
    {
        $client = $this->client(['email' => 'deja@exemple.test', 'consentement_newsletter' => false, 'statut' => 'actif']);

        Subscribe::create(['Subscribe' => 'deja@exemple.test']);

        $this->assertDatabaseCount('crm_clients', 1);
        $this->assertTrue($client->fresh()->consentement_newsletter);
        $this->assertSame('actif', $client->fresh()->statut);
    }

    public function test_commande_boutique_cree_ou_complete_le_client_de_facon_idempotente()
    {
        $utilisateur = $this->creerUtilisateur(0);
        $prospect = $this->client(['email' => $utilisateur->email, 'statut' => 'prospect', 'user_id' => null]);

        Order::create(['Order_Number' => 'CMD-1', 'User_Id' => $utilisateur->id]);
        Order::create(['Order_Number' => 'CMD-2', 'User_Id' => $utilisateur->id]);

        $this->assertDatabaseCount('crm_clients', 1);
        $this->assertSame('actif', $prospect->fresh()->statut);
        $this->assertSame($utilisateur->id, $prospect->fresh()->user_id);
        $this->assertSame(2, $prospect->interactions()->count());
    }

    public function test_commande_d_un_nouvel_utilisateur_cree_un_client_boutique()
    {
        $utilisateur = $this->creerUtilisateur(0);

        Order::create(['Order_Number' => 'CMD-9', 'User_Id' => $utilisateur->id]);

        $client = Client::firstOrFail();
        $this->assertSame('boutique', $client->source);
        $this->assertSame('actif', $client->statut);
        $this->assertSame($utilisateur->id, $client->user_id);
    }
}
