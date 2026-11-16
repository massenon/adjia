<?php

namespace App\Services\Chat;

use App\Http\Services\WhatsappOrderService;
use App\Models\Chat\ChatKbArticle;
use App\Models\Faq;
use App\Support\Quote\QuoteServices;

/**
 * Transforme les résultats de recherche en réponse affichable : texte brut (variables résolues), boutons d'action
 * (liste blanche, URL produites par le serveur) et cartes. Rien de ce qui sort d'ici n'est du HTML.
 */
class AnswerComposer
{
    public const ACTIONS_FORMULAIRE = ['suivi' => 'Suivre ma commande', 'rappel' => 'Être rappelé', 'transfert' => 'Continuer sur WhatsApp'];

    public function __construct(
        private Placeholders $placeholders,
        private WhatsappOrderService $whatsapp,
        private ToolRouter $outils,
    ) {
    }

    /**
     * @param list<array> $hits résultats de Retriever::search
     * @return array{texte: string, boutons: list<array>, cartes: list<array>, article_id: ?int, score: float, sans_reponse: bool}
     */
    public function composer(array $hits, float $seuil): array
    {
        $cartes = array_slice($this->outils->cartes($hits, max(0.3, $seuil * 0.7)), 0, (int) config('chat.max_resultats'));
        $texte = collect($hits)->first(fn ($h) => in_array($h['type'], ['kb', 'faq'], true) && $h['score'] >= $seuil);

        if ($texte) {
            return $this->depuisSavoir($texte, $cartes, (float) $texte['score']);
        }
        if ($cartes !== [] && ($hits[0]['score'] ?? 0) >= $seuil) {
            return [
                'texte' => 'Voici ce que j’ai trouvé dans notre catalogue. Pour un prix ou un délai précis, demandez un devis ou écrivez-nous sur WhatsApp.',
                'boutons' => $this->boutonsParDefaut(),
                'cartes' => $cartes,
                'article_id' => null,
                'score' => (float) $hits[0]['score'],
                'sans_reponse' => false,
            ];
        }

        return $this->inconnu((float) ($hits[0]['score'] ?? 0));
    }

    /** Réponse de repli : on ne devine pas, on met en relation. */
    public function inconnu(float $score = 0.0): array
    {
        return [
            'texte' => 'Je ne suis pas sûr de pouvoir vous répondre précisément, et je préfère ne pas me tromper. Je peux vous mettre en relation avec l’équipe : demandez un devis, écrivez-nous sur WhatsApp ou laissez votre numéro pour être rappelé.',
            'boutons' => $this->boutonsParDefaut(),
            'cartes' => [],
            'article_id' => null,
            'score' => $score,
            'sans_reponse' => true,
        ];
    }

    /** Boutons de mise en relation. */
    public function boutonsParDefaut(): array
    {
        return array_values(array_filter([
            ['type' => 'devis', 'label' => 'Demander un devis'],
            $this->boutonWhatsapp('Écrire sur WhatsApp', 'Bonjour ADJIA Company, j’ai une question.'),
            ['type' => 'action', 'action' => 'rappel', 'label' => 'Être rappelé'],
        ]));
    }

    public function boutonWhatsapp(string $label, string $message): ?array
    {
        return $this->whatsapp->isConfigured() ? ['type' => 'lien', 'label' => $label, 'url' => $this->whatsapp->link($message), 'externe' => true] : null;
    }

    /** Texte d'un article ou d'une FAQ, variables résolues. */
    public function texteSavoir(array $hit): string
    {
        [$reponse, $details] = $this->contenu($hit);

        // Texte brut : toute balise éventuellement saisie dans la base est retirée avant l'envoi au navigateur.
        return trim(strip_tags($this->placeholders->resolve(trim($reponse . ($details !== '' ? "\n\n" . $details : '')))));
    }

    private function depuisSavoir(array $hit, array $cartes, float $score): array
    {
        $article = $hit['type'] === 'kb' ? ChatKbArticle::find($hit['id']) : null;

        return [
            'texte' => $this->texteSavoir($hit),
            'boutons' => $article ? $this->boutons((array) $article->actions) : [],
            'cartes' => $cartes,
            'article_id' => $article?->id,
            'score' => $score,
            'sans_reponse' => false,
        ];
    }

    /** @return array{0: string, 1: string} */
    private function contenu(array $hit): array
    {
        if ($hit['type'] === 'kb') {
            $a = ChatKbArticle::find($hit['id']);

            return [(string) $a?->reponse, trim((string) $a?->details)];
        }
        $f = Faq::find($hit['id']);

        return [trim(strip_tags((string) ($f?->answer_fr ?: $f?->answer))), ''];
    }

    /**
     * Boutons d'un article : liste blanche de types, liens internes seulement (chemin relatif), libellés bornés.
     *
     * @return list<array<string, mixed>>
     */
    public function boutons(array $actions): array
    {
        $boutons = [];
        foreach ($actions as $action) {
            $type = (string) ($action['type'] ?? '');
            $libelle = mb_substr(trim(strip_tags((string) ($action['label'] ?? ''))), 0, 40);
            if ($type === 'devis') {
                $service = (string) ($action['service'] ?? '');
                $boutons[] = ['type' => 'devis', 'label' => $libelle ?: 'Demander un devis', 'service' => array_key_exists($service, QuoteServices::options()) ? $service : null];
            } elseif ($type === 'whatsapp') {
                $b = $this->boutonWhatsapp($libelle ?: 'Commander via WhatsApp', 'Bonjour ADJIA Company, je souhaite passer commande.');
                $b && $boutons[] = $b;
            } elseif ($type === 'lien' && preg_match('~^/(?!/)[^\s<>"\']*$~', (string) ($action['url'] ?? ''))) {
                $boutons[] = ['type' => 'lien', 'label' => $libelle ?: 'Voir la page', 'url' => $action['url']];
            } elseif (isset(self::ACTIONS_FORMULAIRE[$type])) {
                $boutons[] = ['type' => 'action', 'action' => $type, 'label' => $libelle ?: self::ACTIONS_FORMULAIRE[$type]];
            }
        }

        return $boutons;
    }
}
