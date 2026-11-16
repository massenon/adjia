<?php

namespace Database\Seeders;

use App\Models\Crm\Client;
use App\Models\Crm\Interaction;
use App\Models\Crm\Opportunite;
use App\Models\Crm\Relance;
use Illuminate\Database\Seeder;

/**
 * Données fictives pour la démonstration du CRM. Réservé à l'usage local : refuse de s'exécuter en production.
 */
class CrmDemoSeeder extends Seeder
{
    public function run()
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->error('CrmDemoSeeder est réservé aux environnements local et testing.');

            return;
        }

        Client::factory()->count(40)->create()->each(function (Client $client) {
            Interaction::factory()->count(rand(0, 3))->create(['client_id' => $client->id]);
            Opportunite::factory()->count(rand(0, 2))->create(['client_id' => $client->id]);
            if (rand(0, 1)) {
                Relance::factory()->create(['client_id' => $client->id]);
            }
            $client->recalculerValeur();
            $client->forceFill(['derniere_interaction_at' => $client->interactions()->max('date_interaction')])->save();
        });
    }
}
