<?php

namespace App\Services\Crm;

use App\Models\Admin\Billing;
use App\Models\Admin\Order;
use App\Models\Admin\Subscribe;
use App\Models\Crm\Client;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * Alimente le CRM depuis le site : commandes boutique et inscriptions newsletter.
 * Idempotent : un client existant (même compte ou même e-mail) est complété, jamais dupliqué.
 */
class ClientSynchroniseur
{
    public function __construct(private InteractionService $interactions)
    {
    }

    public function depuisAbonne(Subscribe $abonne): ?Client
    {
        $email = mb_strtolower(trim((string) $abonne->Subscribe));
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return null;
        }

        $client = Client::where('email', $email)->first();
        if ($client === null) {
            return Client::create([
                'nom' => Str::before($email, '@'),
                'email' => $email,
                'source' => 'site',
                'statut' => 'prospect',
                'consentement_newsletter' => true,
            ]);
        }

        if (! $client->consentement_newsletter) {
            $client->update(['consentement_newsletter' => true]);
        }

        return $client;
    }

    public function depuisCommande(Order $commande): ?Client
    {
        $utilisateur = $commande->User_Id ? User::find($commande->User_Id) : null;
        $facturation = $commande->Billing_Id ? Billing::find($commande->Billing_Id) : null;
        $email = mb_strtolower(trim((string) ($utilisateur->email ?? $facturation->Email ?? '')));
        if ($utilisateur === null && $email === '') {
            return null;
        }

        $client = Client::where(function ($q) use ($utilisateur, $email) {
            if ($utilisateur) {
                $q->orWhere('user_id', $utilisateur->id);
            }
            if ($email !== '') {
                $q->orWhere('email', $email);
            }
        })->first();

        if ($client === null) {
            $client = Client::create([
                'nom' => $utilisateur->name ?? $facturation->Name ?? Str::before($email, '@'),
                'email' => $email ?: null,
                'telephone' => $utilisateur->Number ?? null,
                'adresse' => $facturation->Street ?? null,
                'source' => 'boutique',
                'statut' => 'actif',
                'user_id' => $utilisateur?->id,
            ]);
        } else {
            $client->fill([
                'user_id' => $client->user_id ?? $utilisateur?->id,
                'statut' => in_array($client->statut, ['prospect', 'inactif'], true) ? 'actif' : $client->statut,
            ])->save();
        }

        $this->interactions->enregistrer($client, [
            'type' => 'note',
            'resume' => 'Commande boutique n° ' . ($commande->Order_Number ?: $commande->id) . '.',
            'date_interaction' => $commande->created_at ?? now(),
        ], null);

        return $client;
    }
}
