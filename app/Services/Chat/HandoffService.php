<?php

namespace App\Services\Chat;

use App\Http\Services\WhatsappOrderService;
use App\Models\Chat\ChatConversation;
use App\Models\Crm\Client;
use App\Models\Crm\Relance;
use App\Services\Crm\DevisService;
use App\Services\Crm\InteractionService;
use Illuminate\Support\Facades\DB;

/**
 * Passage de l'assistant à un humain : lien WhatsApp avec un résumé court (jamais de donnée personnelle ajoutée) ou
 * demande de rappel, qui crée dans le CRM un client, une interaction (résumé de la conversation) et une relance.
 * La demande de rappel est idempotente : renvoyer le formulaire ne crée ni second client ni seconde relance.
 */
class HandoffService
{
    public function __construct(
        private WhatsappOrderService $whatsapp,
        private DevisService $devis,
        private InteractionService $interactions,
    ) {
    }

    /** Lien wa.me avec les dernières questions du visiteur ; null si aucun numéro WhatsApp n'est configuré. */
    public function lienWhatsapp(ChatConversation $conversation): ?string
    {
        if (! $this->whatsapp->isConfigured()) {
            return null;
        }
        $questions = $this->questions($conversation, 3, 160);
        $message = 'Bonjour ADJIA Company, je viens du chat du site.' . ($questions ? "\nMa demande :\n- " . implode("\n- ", $questions) : '');
        $this->marquerTransferee($conversation);

        return $this->whatsapp->link($message);
    }

    /**
     * @param array{nom: string, telephone: string, email?: ?string} $contact
     * @return array{0: Client, 1: bool} le client et « relance créée ? »
     */
    public function rappel(ChatConversation $conversation, array $contact): array
    {
        return DB::transaction(function () use ($conversation, $contact) {
            $conversation = ChatConversation::lockForUpdate()->find($conversation->id);
            $marqueur = '[chat ' . substr($conversation->uuid, 0, 8) . ']';

            $client = $conversation->client_id ? Client::find($conversation->client_id) : null;
            if ($client === null) {
                $email = trim((string) ($contact['email'] ?? '')) ?: null;
                $client = $this->devis->client($contact['nom'], $contact['telephone'], $email);
                if ($client->wasRecentlyCreated) {
                    $client->update(['etiquettes' => ['chat']]);
                }
            }

            $existe = Relance::where('client_id', $client->id)->where('statut', 'a_faire')->where('message', 'like', '%' . $marqueur . '%')->exists();
            if (! $existe) {
                $questions = $this->questions($conversation, 5, 200);
                $this->interactions->enregistrer($client, [
                    'type' => 'note',
                    'resume' => 'Rappel demandé depuis l’assistant de chat ' . $marqueur . '.' . ($questions ? "\nQuestions posées :\n- " . implode("\n- ", $questions) : ''),
                ], null);
                Relance::create([
                    'client_id' => $client->id, 'canal' => 'whatsapp', 'echeance' => now()->addHour(), 'statut' => 'a_faire',
                    'message' => 'Rappeler ou écrire à ce visiteur du chat. ' . $marqueur,
                ]);
            }

            $conversation->forceFill(['client_id' => $client->id])->save();
            $this->marquerTransferee($conversation);

            return [$client, ! $existe];
        });
    }

    /** @return list<string> */
    private function questions(ChatConversation $conversation, int $max, int $longueur): array
    {
        return $conversation->messages()->where('role', 'user')->whereNull('mode')->reorder('id', 'desc')->limit($max)->pluck('contenu')
            ->reverse()->map(fn ($t) => mb_substr(preg_replace('/\s+/u', ' ', $t) ?? '', 0, $longueur))->values()->all();
    }

    private function marquerTransferee(ChatConversation $conversation): void
    {
        if ($conversation->statut !== 'resolue') {
            $conversation->forceFill(['statut' => 'transferee'])->save();
        }
    }
}
