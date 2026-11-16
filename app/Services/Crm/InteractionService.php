<?php

namespace App\Services\Crm;

use App\Models\Crm\Client;
use App\Models\Crm\Interaction;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class InteractionService
{
    /** Enregistre une interaction et met à jour la date de dernière interaction du client. */
    public function enregistrer(Client $client, array $donnees, ?int $auteurId): Interaction
    {
        return DB::transaction(function () use ($client, $donnees, $auteurId) {
            $date = isset($donnees['date_interaction']) ? Carbon::parse($donnees['date_interaction']) : now();

            $interaction = $client->interactions()->create([
                'type' => $donnees['type'],
                'resume' => $donnees['resume'],
                'date_interaction' => $date,
                'auteur_id' => $auteurId,
            ]);

            if ($client->derniere_interaction_at === null || $date->gt($client->derniere_interaction_at)) {
                $client->forceFill(['derniere_interaction_at' => $date])->save();
            }

            return $interaction;
        });
    }
}
