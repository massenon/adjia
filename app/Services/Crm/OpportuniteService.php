<?php

namespace App\Services\Crm;

use App\Models\Crm\Client;
use App\Models\Crm\Opportunite;
use Illuminate\Support\Facades\DB;

class OpportuniteService
{
    private const ETAPES_CLOSES = ['gagne', 'perdu'];

    /** Crée ou met à jour une opportunité (probabilité par défaut selon l'étape, date de clôture, valeur client). */
    public function enregistrer(?Opportunite $opportunite, array $donnees): Opportunite
    {
        return DB::transaction(function () use ($opportunite, $donnees) {
            $opportunite ??= new Opportunite();
            $ancienClientId = $opportunite->client_id;

            $opportunite->fill($donnees)->unsetRelation('client');
            if (in_array($opportunite->etape, self::ETAPES_CLOSES, true)) {
                $opportunite->probabilite = Opportunite::PROBABILITES[$opportunite->etape];
            } elseif (($donnees['probabilite'] ?? null) === null) {
                $opportunite->probabilite = Opportunite::PROBABILITES[$opportunite->etape];
            }
            $opportunite->cloture_le = in_array($opportunite->etape, self::ETAPES_CLOSES, true)
                ? ($opportunite->cloture_le ?? now())
                : null;
            $opportunite->save();

            $this->actualiserClients($opportunite, $ancienClientId);

            return $opportunite;
        });
    }

    public function changerEtape(Opportunite $opportunite, string $etape): Opportunite
    {
        if ($opportunite->etape === $etape) {
            return $opportunite;
        }

        return $this->enregistrer($opportunite, [
            'etape' => $etape,
            'probabilite' => Opportunite::PROBABILITES[$etape],
        ]);
    }

    public function supprimer(Opportunite $opportunite): void
    {
        DB::transaction(function () use ($opportunite) {
            $opportunite->delete();
            $opportunite->client->recalculerValeur();
        });
    }

    private function actualiserClients(Opportunite $opportunite, ?int $ancienClientId): void
    {
        $client = $opportunite->client;
        if ($opportunite->etape === 'gagne' && $client->statut === 'prospect') {
            $client->statut = 'actif';
        }
        $client->recalculerValeur();

        if ($ancienClientId && $ancienClientId !== $opportunite->client_id) {
            Client::find($ancienClientId)?->recalculerValeur();
        }
    }
}
