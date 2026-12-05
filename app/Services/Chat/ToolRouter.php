<?php

namespace App\Services\Chat;

use App\Http\Services\WhatsappOrderService;
use App\Models\Facturation\Document;
use App\Support\ResponsiveImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use InvalidArgumentException;

/**
 * Outils de l'assistant, tous en LECTURE SEULE et listés ici : tout autre nom est refusé. Les résultats sont des
 * données (jamais du HTML) que le moteur et la vue transforment en cartes, boutons et textes échappés.
 *  - rechercher_produits : produits actifs, catégories et formations correspondant à la question ;
 *  - suivre_commande     : numéro + téléphone/e-mail obligatoires (voir OrderLookupService) ;
 *  - etat_devis          : uniquement pour un lien signé valide déjà émis par la facturation.
 */
class ToolRouter
{
    public const OUTILS = ['rechercher_produits', 'suivre_commande', 'etat_devis'];

    public function __construct(
        private Retriever $retriever,
        private OrderLookupService $commandes,
        private WhatsappOrderService $whatsapp,
    ) {
    }

    /** @return array<string, mixed> */
    public function lancer(string $outil, array $arguments): array
    {
        if (! in_array($outil, self::OUTILS, true)) {
            throw new InvalidArgumentException('Outil non autorisé.');
        }

        return match ($outil) {
            'rechercher_produits' => ['cartes' => $this->cartes($this->retriever->search((string) ($arguments['requete'] ?? ''), (int) ($arguments['limite'] ?? 3), ['produit', 'categorie', 'formation']), (float) ($arguments['seuil'] ?? 0.3))],
            'suivre_commande' => ['commande' => $this->commandes->trouver((string) ($arguments['numero'] ?? ''), (string) ($arguments['contact'] ?? ''))],
            'etat_devis' => ['devis' => $this->etatDevis((string) ($arguments['url'] ?? ''))],
        };
    }

    /** URL de lien signé de facturation présente dans un message, ou null. */
    public function lienDevis(string $message): ?string
    {
        if (preg_match('~https?://[^\s<>"\']+/document/[A-Za-z0-9]{20,64}[^\s<>"\']*~', $message, $m)) {
            return $m[0];
        }

        return null;
    }

    /** @return array{numero: string, type: string, statut: string}|null */
    private function etatDevis(string $url): ?array
    {
        $requete = Request::create($url);
        if (! URL::hasValidSignature($requete) || ! preg_match('~/document/([A-Za-z0-9]{20,64})$~', $requete->path(), $m)) {
            return null;
        }
        $document = Document::where('jeton', $m[1])->first();

        return $document === null ? null : ['numero' => $document->reference(), 'type' => $document->libelleType(), 'statut' => $document->libelleStatut()];
    }

    /**
     * Cartes affichables (liens relatifs, texte brut) pour les résultats de recherche au-dessus du seuil.
     *
     * @param list<array> $hits
     * @return list<array<string, mixed>>
     */
    public function cartes(array $hits, float $seuil): array
    {
        $cartes = [];
        foreach ($hits as $hit) {
            if ($hit['score'] < $seuil || ! in_array($hit['type'], ['produit', 'categorie', 'formation'], true)) {
                continue;
            }
            $extra = $hit['doc']['extra'];
            $carte = ['type' => $hit['type'], 'titre' => $hit['titre']];
            if ($hit['type'] === 'produit') {
                $carte['url'] = route('single.product', $extra['slug'], false);
                $carte['image'] = $extra['image'] ? ResponsiveImage::url(ProductImage() . $extra['image'], 160) : null;
                $carte['prix'] = $extra['prix'] <= 0 ? 'Sur demande' : ($extra['a_partir_de'] ? 'Dès ' : '') . currencyConverter($extra['prix']);
                $carte['whatsapp'] = $this->whatsapp->isConfigured() ? $this->whatsapp->link('Bonjour ADJIA Company, je souhaite commander : ' . $hit['titre']) : null;
                $carte['devis_produit'] = $hit['titre'];
            } elseif ($hit['type'] === 'categorie') {
                $carte['url'] = route('category.product', $extra['slug'], false);
            } else {
                $carte['url'] = route('formations.show', $extra['slug'], false);
            }
            $cartes[] = $carte;
        }

        return $cartes;
    }
}
