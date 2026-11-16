<?php

namespace App\Services\Crm;

use App\Models\Crm\Client;
use App\Models\Crm\Opportunite;
use App\Models\Crm\Relance;
use App\Models\DevisDemande;
use App\Models\Front\Contactus;
use App\Support\Crm\PhoneNumber;
use App\Support\Quote\QuoteServices;
use Illuminate\Support\Facades\DB;

/**
 * Demande de devis du site : client du CRM (réutilisé si même e-mail ou même téléphone), opportunité « Devis: <service> »
 * à l'étape « nouveau » (montant 0 = à chiffrer, convention du CRM) et relance J+1, plus une ligne « messages de contact »
 * pour l'historique admin. Idempotent : une seconde demande identique dans les 24 h réutilise l'opportunité ouverte.
 */
class DevisService
{
    public function __construct(private OpportuniteService $opportunites, private InteractionService $interactions)
    {
    }

    /**
     * @param array{chemin: string, nom: string, mime: string}|null $fichier
     * @return array{0: DevisDemande, 1: bool} la demande et « nouvelle opportunité créée ? »
     */
    public function enregistrer(array $d, ?array $fichier): array
    {
        return DB::transaction(function () use ($d, $fichier) {
            $email = trim((string) ($d['email'] ?? '')) ?: null;
            $client = $this->client($d['nom'], $d['telephone'], $email);
            $libelle = QuoteServices::label($d['service']);
            $titre = 'Devis: ' . $libelle;

            $opportunite = Opportunite::where('client_id', $client->id)->where('titre', $titre)->where('etape', 'nouveau')
                ->where('created_at', '>=', now()->subDay())->first();
            $creee = $opportunite === null;
            if ($creee) {
                $opportunite = $this->opportunites->enregistrer(null, ['client_id' => $client->id, 'titre' => $titre, 'montant' => 0, 'etape' => 'nouveau']);
                Relance::create([
                    'client_id' => $client->id,
                    'opportunite_id' => $opportunite->id,
                    'canal' => 'whatsapp',
                    'echeance' => now()->addDay(),
                    'statut' => 'a_faire',
                    'message' => 'Répondre à la demande de devis « ' . $libelle . ' » et chiffrer le projet.',
                ]);
            }

            $contact = Contactus::create([
                'FirstName' => mb_substr($d['nom'], 0, 120),
                'LastName' => '(demande de devis)',
                'Email' => $email ?? '',
                'ContactNumber' => $d['telephone'],
                'Message' => $this->resume($d, $libelle) . ($fichier ? "\nPièce jointe : " . $fichier['nom'] . ' (téléchargeable dans « Demandes de devis »).' : ''),
            ]);

            $this->interactions->enregistrer($client, ['type' => 'note', 'resume' => 'Demande de devis depuis le site : ' . $libelle . '.'], null);

            $demande = DevisDemande::create([
                'client_id' => $client->id,
                'opportunite_id' => $opportunite->id,
                'contactus_id' => $contact->id,
                'service' => $d['service'],
                'produit' => $d['produit'] ?? null,
                'dimensions' => $d['dimensions'] ?? null,
                'message' => $d['message'] ?? null,
                'fichier_chemin' => $fichier['chemin'] ?? null,
                'fichier_nom' => $fichier['nom'] ?? null,
                'fichier_mime' => $fichier['mime'] ?? null,
            ]);

            return [$demande, $creee];
        });
    }

    /** Résumé lisible de la demande (message de contact, WhatsApp). */
    public function resume(array $d, ?string $libelle = null): string
    {
        $lignes = ['Demande de devis : ' . ($libelle ?? QuoteServices::label($d['service']))];
        foreach (['produit' => 'Produit', 'dimensions' => 'Dimensions / quantité', 'message' => 'Message'] as $cle => $nom) {
            if (! empty($d[$cle])) {
                $lignes[] = $nom . ' : ' . $d[$cle];
            }
        }

        return implode("\n", $lignes);
    }

    /** Client existant (même e-mail ou même téléphone) ou nouveau prospect ; réutilisé par l'assistant de chat. */
    public function client(string $nom, string $telephone, ?string $email): Client
    {
        $tel = PhoneNumber::normalize($telephone);
        $client = Client::where(function ($q) use ($email, $tel) {
            if ($email) {
                $q->orWhere('email', mb_strtolower($email));
            }
            if ($tel) {
                $q->orWhere('telephone', $tel)->orWhere('whatsapp', $tel);
            }
        })->first();

        if ($client) {
            return $client;
        }

        return Client::create([
            'nom' => $nom, 'email' => $email, 'telephone' => $telephone, 'whatsapp' => $telephone,
            'source' => 'site', 'statut' => 'prospect', 'etiquettes' => ['devis'],
        ]);
    }
}
