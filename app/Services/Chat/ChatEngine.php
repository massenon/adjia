<?php

namespace App\Services\Chat;

use App\Models\Chat\ChatConversation;
use App\Models\Chat\ChatKbArticle;
use App\Models\Chat\ChatMessage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Moteur de réponse. La recherche dans la base de connaissances (Retriever + AnswerComposer) est la base et fonctionne
 * sans clé. Le mode IA (ClaudeClient) est optionnel : il reformule STRICTEMENT à partir des extraits trouvés ; en cas de
 * quota atteint, d'erreur ou de limite de l'API, la réponse de la recherche est utilisée telle quelle.
 */
class ChatEngine
{
    public function __construct(
        private FrenchTextNormalizer $normalizer,
        private Retriever $retriever,
        private AnswerComposer $composer,
        private ToolRouter $outils,
        private ClaudeClient $claude,
        private ChatSettings $reglages,
    ) {
    }

    /** Réponse à un message libre de l'utilisateur ; enregistre la question et la réponse. */
    public function repondre(ChatConversation $conversation, string $saisie): ChatMessage
    {
        $texte = $this->normalizer->clean($saisie, (int) config('chat.max_message'));
        $this->enregistrer($conversation, 'user', $texte);

        $lien = $this->outils->lienDevis($texte);
        if ($lien !== null) {
            return $this->reponseDevis($conversation, $lien);
        }

        $hits = $this->retriever->search($texte, 6);
        $reponse = $this->composer->composer($hits, $this->reglages->seuil());
        $mode = 'retrieval';
        $jetons = [0, 0];

        if ($hits !== [] && $this->reglages->iaActive() && $this->quotaDisponible()) {
            try {
                [$ia, $jetons] = $this->reponseIa($conversation, $texte, $hits);
                $mode = 'ia';
                if ($ia['sans_reponse']) {
                    $reponse = $this->composer->inconnu($reponse['score']);
                    $reponse['texte'] = $ia['texte'] !== '' ? $ia['texte'] : $reponse['texte'];
                } else {
                    $reponse['texte'] = $ia['texte'];
                    $reponse['sans_reponse'] = false;
                }
            } catch (Throwable $e) {
                // Repli silencieux pour le visiteur ; on ne journalise que la classe de l'erreur et l'identifiant de conversation.
                Log::warning('chat.ia_repli', ['conversation' => $conversation->uuid, 'erreur' => class_basename($e)]);
                $mode = 'retrieval';
            }
        }

        $message = $this->enregistrer($conversation, 'assistant', $reponse['texte'], [
            'mode' => $mode, 'score' => $reponse['score'], 'sans_reponse' => $reponse['sans_reponse'], 'article_id' => $reponse['article_id'],
            'meta' => ['boutons' => $reponse['boutons'], 'cartes' => $reponse['cartes']],
            'tokens_entree' => $jetons[0], 'tokens_sortie' => $jetons[1],
        ]);
        if ($reponse['sans_reponse']) {
            $this->marquerQuestionSansReponse($conversation, $message);
        }
        if ($reponse['article_id']) {
            ChatKbArticle::whereKey($reponse['article_id'])->increment('utilisations');
        }

        return $message;
    }

    /** Suivi de commande demandé par le formulaire : numéro ET contact obligatoires, réponse identique en cas d'échec. */
    public function suivreCommande(ChatConversation $conversation, string $numero, string $contact): ChatMessage
    {
        $this->enregistrer($conversation, 'user', 'Suivi de la commande ' . mb_substr(trim($numero), 0, 40), ['mode' => 'outil']);
        $resultat = $this->outils->lancer('suivre_commande', ['numero' => $numero, 'contact' => $contact])['commande'];

        if ($resultat === null) {
            return $this->enregistrer($conversation, 'assistant', 'Je ne trouve aucune commande avec ces informations. Vérifiez le numéro et le téléphone (ou l’e-mail) utilisés à la commande, ou contactez-nous.', [
                'mode' => 'outil', 'meta' => ['boutons' => $this->composer->boutonsParDefaut(), 'cartes' => []],
            ]);
        }

        return $this->enregistrer($conversation, 'assistant', sprintf(
            "Commande %s du %s : %s.\nPaiement : %s. Total : %s (%d article%s).",
            $resultat['numero'], $resultat['date'], $resultat['statut'], $resultat['paiement'], $resultat['total'], $resultat['articles'], $resultat['articles'] > 1 ? 's' : ''
        ), ['mode' => 'outil', 'meta' => ['boutons' => [], 'cartes' => []]]);
    }

    private function reponseDevis(ChatConversation $conversation, string $lien): ChatMessage
    {
        $devis = $this->outils->lancer('etat_devis', ['url' => $lien])['devis'];
        $texte = $devis
            ? sprintf('%s %s : %s.', $devis['type'], $devis['numero'], $devis['statut'])
            : 'Ce lien n’est pas valide ou a expiré. Contactez-nous pour recevoir un nouveau lien.';

        return $this->enregistrer($conversation, 'assistant', $texte, ['mode' => 'outil', 'meta' => ['boutons' => $devis ? [] : $this->composer->boutonsParDefaut(), 'cartes' => []]]);
    }

    /** @return array{0: array{texte: string, sans_reponse: bool}, 1: array{0: int, 1: int}} */
    private function reponseIa(ChatConversation $conversation, string $texte, array $hits): array
    {
        $extraits = [];
        foreach (array_slice($hits, 0, 5) as $hit) {
            $contenu = in_array($hit['type'], ['kb', 'faq'], true) ? $this->composer->texteSavoir($hit) : $hit['titre'] . $this->detailCatalogue($hit);
            $extraits[] = sprintf('<extrait source="%s" titre="%s">%s</extrait>', $hit['type'], $this->echapper($hit['titre']), $this->echapper($contenu));
        }

        $messages = [];
        $historique = ChatMessage::where('conversation_id', $conversation->id)->orderByDesc('id')->limit((int) config('chat.historique_ia') + 1)->get()->reverse()->values();
        foreach ($historique as $m) {
            $messages[] = ['role' => $m->role, 'content' => $this->echapper(mb_substr($m->contenu, 0, 500))];
        }
        // Le dernier message (la question) porte les extraits ; l'historique ne contient que du texte échappé.
        array_pop($messages);
        $messages = $this->alterner($messages);
        $messages[] = ['role' => 'user', 'content' => "<extraits>\n" . implode("\n", $extraits) . "\n</extraits>\n<question>" . $this->echapper($texte) . '</question>'];

        $resultat = $this->claude->demander($this->reglages->get('modele'), ClaudeClient::SYSTEME, $messages);

        return [$this->assainir($resultat['texte']), [$resultat['entree'], $resultat['sortie']]];
    }

    private function detailCatalogue(array $hit): string
    {
        $extra = $hit['doc']['extra'];
        if ($hit['type'] !== 'produit') {
            return '';
        }

        if ($extra['prix'] <= 0) {
            return ' — prix sur demande (devis gratuit)';
        }

        return ' — ' . ($extra['a_partir_de'] ? 'à partir de ' : 'prix : ') . number_format($extra['prix'], 0, ',', ' ') . ' FCFA';
    }

    /** Neutralise les balises : une donnée ne peut pas fermer le bloc qui l'encadre. */
    private function echapper(string $texte): string
    {
        return str_replace(['&', '<', '>'], ['&amp;', '&lt;', '&gt;'], $texte);
    }

    /** L'API exige que la conversation commence par un message « user » (deux messages consécutifs du même rôle sont fusionnés par l'API). */
    private function alterner(array $messages): array
    {
        while ($messages !== [] && $messages[0]['role'] !== 'user') {
            array_shift($messages);
        }

        return $messages;
    }

    /** Texte brut uniquement : balises, liens et marquage markdown retirés, longueur bornée. @return array{texte: string, sans_reponse: bool} */
    public function assainir(string $brut): array
    {
        $sans = str_contains($brut, '[SANS_REPONSE]');
        $texte = str_replace('[SANS_REPONSE]', '', $brut);
        $texte = html_entity_decode(strip_tags($texte), ENT_QUOTES);
        $texte = preg_replace('~https?://\S+|www\.\S+~i', '', $texte);
        $texte = preg_replace('/[*_`#>]+/', '', (string) $texte);
        $texte = trim(preg_replace("/[ \t]+/", ' ', preg_replace("/\n{3,}/", "\n\n", (string) $texte)));

        return ['texte' => mb_substr($texte, 0, 900), 'sans_reponse' => $sans];
    }

    private function quotaDisponible(): bool
    {
        $utilises = ChatMessage::where('mode', 'ia')->where('role', 'assistant')->where('created_at', '>=', today())->count();

        return $utilises < (int) $this->reglages->get('quota_ia_quotidien');
    }

    private function marquerQuestionSansReponse(ChatConversation $conversation, ChatMessage $reponse): void
    {
        ChatMessage::where('conversation_id', $conversation->id)->where('role', 'user')->where('id', '<', $reponse->id)->orderByDesc('id')->limit(1)
            ->update(['sans_reponse' => true, 'score' => $reponse->score]);
    }

    private function enregistrer(ChatConversation $conversation, string $role, string $contenu, array $extra = []): ChatMessage
    {
        return DB::transaction(function () use ($conversation, $role, $contenu, $extra) {
            $message = ChatMessage::create(['conversation_id' => $conversation->id, 'role' => $role, 'contenu' => $contenu, 'created_at' => now()] + $extra);
            $conversation->forceFill(['nb_messages' => $conversation->nb_messages + 1, 'derniere_activite_at' => now()]);
            if ($role === 'assistant' && ($extra['mode'] ?? null) === 'ia') {
                $conversation->mode = 'ia';
            }
            if ($conversation->statut === 'abandonnee') {
                $conversation->statut = 'ouverte';
            }
            $conversation->save();

            return $message;
        });
    }
}
