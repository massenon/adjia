<?php

namespace App\Services\Crm;

use App\Models\Crm\Client;
use App\Models\Crm\Relance;
use App\Models\Formation;
use App\Models\FormationInscription;
use App\Support\Crm\PhoneNumber;
use Illuminate\Support\Facades\DB;

/**
 * Inscription à une formation : client du CRM (réutilisé si même e-mail ou même téléphone), opportunité
 * « Formation: <titre> » et relance J+1. Idempotent : une seconde demande du même client pour la même formation
 * ne crée ni nouvelle opportunité ni nouvelle relance.
 */
class FormationInscriptionService
{
    public function __construct(
        private OpportuniteService $opportunites,
        private InteractionService $interactions,
    ) {
    }

    /** @return array{0: FormationInscription, 1: bool} l'inscription et « créée à l'instant ? » */
    public function inscrire(Formation $formation, array $donnees): array
    {
        return DB::transaction(function () use ($formation, $donnees) {
            $email = mb_strtolower(trim($donnees['email']));
            $client = $this->client($donnees['nom'], $donnees['telephone'], $email);

            $existante = FormationInscription::where('formation_id', $formation->id)->where('client_id', $client->id)->first();
            if ($existante) {
                return [$existante, false];
            }

            $opportunite = $this->opportunites->enregistrer(null, [
                'client_id' => $client->id,
                'titre' => 'Formation: ' . $formation->titre,
                'montant' => (int) $formation->prix,
                'etape' => 'nouveau',
            ]);

            Relance::create([
                'client_id' => $client->id,
                'opportunite_id' => $opportunite->id,
                'canal' => 'whatsapp',
                'echeance' => now()->addDay(),
                'statut' => 'a_faire',
                'message' => 'Confirmer l’inscription à « ' . $formation->titre . ' » et proposer une date de session.',
            ]);

            $this->interactions->enregistrer($client, [
                'type' => 'note',
                'resume' => 'Demande d’inscription à la formation « ' . $formation->titre . ' » depuis le site.',
            ], null);

            $inscription = FormationInscription::create([
                'formation_id' => $formation->id,
                'formation_session_id' => $donnees['session_id'] ?? null,
                'client_id' => $client->id,
                'opportunite_id' => $opportunite->id,
                'nom' => $donnees['nom'],
                'telephone' => $donnees['telephone'],
                'email' => $email,
                'message' => $donnees['message'] ?? null,
            ]);

            return [$inscription, true];
        });
    }

    private function client(string $nom, string $telephone, string $email): Client
    {
        $tel = PhoneNumber::normalize($telephone);
        $client = Client::where(function ($q) use ($email, $tel) {
            $q->where('email', $email);
            if ($tel) {
                $q->orWhere('telephone', $tel)->orWhere('whatsapp', $tel);
            }
        })->first();

        if ($client) {
            return $client;
        }

        return Client::create([
            'nom' => $nom, 'email' => $email, 'telephone' => $telephone, 'whatsapp' => $telephone,
            'source' => 'site', 'statut' => 'prospect', 'etiquettes' => ['formation'],
        ]);
    }
}
