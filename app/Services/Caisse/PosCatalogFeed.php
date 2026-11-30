<?php

namespace App\Services\Caisse;

use App\Models\Admin\Product;
use App\Models\Caisse\PointVente;
use App\Models\Crm\Client;
use App\Models\Stock\Article;
use App\Services\Facturation\Parametres;
use App\Support\Facturation\Decimals;
use App\Support\ResponsiveImage;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Données envoyées à l'appareil de caisse pour travailler sans Internet : catalogue public, paramètres d'affichage, clients récents
 * (nom et téléphone seulement). Rien d'autre : ni coûts, ni e-mails, ni notes. Le catalogue est versionné par un ETag (If-None-Match)
 * et peut être demandé en différentiel (updated_since).
 */
class PosCatalogFeed
{
    public const VERSION_API = 1;

    public function __construct(private Parametres $parametres, private CaisseSettings $reglages)
    {
    }

    /** Empreinte du catalogue : change dès qu'un produit actif, son prix ou son stock suivi change. */
    public function etag(?PointVente $pv): string
    {
        $produits = Product::where('Status', 1)->selectRaw('COUNT(*) AS n, MAX(updated_at) AS maj, SUM(Price + Discount_Price) AS prix')->first();
        $stock = DB::table('stock_articles')->where('suivre_ventes', true)->whereNotNull('produit_id')->selectRaw('COUNT(*) AS n, MAX(updated_at) AS maj')->first();
        $niveaux = $pv?->emplacement_id ? DB::table('stock_niveaux')->where('emplacement_id', $pv->emplacement_id)->selectRaw('MAX(updated_at) AS maj, SUM(quantite) AS total')->first() : null;

        return '"' . md5(implode('|', [self::VERSION_API, $pv?->id, $produits->n, $produits->maj, $produits->prix, $stock->n, $stock->maj, $niveaux->maj ?? '', $niveaux->total ?? ''])) . '"';
    }

    /**
     * @return array{version: int, etag: string, genere_le: string, complet: bool, ids: array<int, int>, produits: array<int, array<string, mixed>>}
     */
    public function catalogue(?PointVente $pv, ?Carbon $depuis = null): array
    {
        $requete = Product::where('Status', 1)->select('id', 'fr_Product_Name', 'en_Product_Name', 'Price', 'Discount_Price', 'price_from', 'Primary_Image', 'Category_Id', 'updated_at');
        $ids = (clone $requete)->pluck('id')->map(fn ($i) => (int) $i)->all();
        $produits = $depuis ? $requete->where('updated_at', '>', $depuis)->get() : $requete->orderBy('fr_Product_Name')->get();

        $articles = Article::where('suivre_ventes', true)->where('actif', true)->whereIn('produit_id', $produits->pluck('id'))->get(['id', 'produit_id', 'reference'])->keyBy('produit_id');
        $niveaux = $pv?->emplacement_id
            ? DB::table('stock_niveaux')->where('emplacement_id', $pv->emplacement_id)->whereIn('article_id', $articles->pluck('id'))->pluck('quantite', 'article_id')
            : collect();
        $categories = DB::table('categories')->whereIn('id', $produits->pluck('Category_Id')->filter())->pluck('fr_Category_Name', 'id');

        return [
            'version' => self::VERSION_API,
            'etag' => $this->etag($pv),
            'genere_le' => now()->toIso8601String(),
            'complet' => $depuis === null,
            'ids' => $ids,
            'produits' => $produits->map(function (Product $p) use ($articles, $niveaux, $categories) {
                $article = $articles->get($p->id);

                return [
                    'id' => $p->id,
                    'nom' => (string) ($p->fr_Product_Name ?: $p->en_Product_Name),
                    'prix' => Decimals::scaled((float) $p->Discount_Price > 0 ? $p->Discount_Price : $p->Price, 0),
                    'prix_depuis' => (bool) $p->price_from,
                    'image' => $this->miniature($p->Primary_Image),
                    'categorie' => $categories[$p->Category_Id] ?? null,
                    'reference' => $article?->reference,
                    'suivi' => $article !== null,
                    'stock' => $article ? (float) ($niveaux[$article->id] ?? 0) : null,
                ];
            })->values()->all(),
        ];
    }

    /**
     * Paramètres d'affichage : société (déjà publique sur les factures pro forma), TVA, modes d'encaissement, plafonds de remise.
     *
     * @return array<string, mixed>
     */
    public function parametres(?PointVente $pv): array
    {
        $societe = $this->parametres->societe();

        return [
            'version' => self::VERSION_API,
            'societe' => [
                'nom' => $societe['raison_sociale'], 'adresse' => $societe['adresse'], 'telephone' => $societe['telephone'],
                'ifu' => $societe['ifu'], 'rccm' => $societe['rccm'],
            ],
            'tva' => ['active' => $this->parametres->tvaActive(), 'taux' => $this->parametres->tauxTva(), 'mention' => $societe['mention_sans_tva']],
            'modes' => collect($this->reglages->modes())->map(fn ($m, $code) => ['code' => $code] + $m)->values()->all(),
            'remises' => ['ligne_max' => $this->reglages->plafondLigne(), 'globale_max' => $this->reglages->plafondGlobal()],
            'ticket' => [
                'format' => $pv?->format_ticket ?? '80', 'entete' => $this->reglages->get('ticket_entete'), 'remerciement' => $this->reglages->get('ticket_remerciement'),
                'pied' => $this->reglages->get('ticket_pied'),
            ],
            'verrou_minutes' => (int) $this->reglages->get('verrou_minutes'),
        ];
    }

    /** @return array<int, array{id: int, nom: string, telephone: ?string}> */
    public function clientsRecents(int $limite = 300): array
    {
        return Client::query()->whereNotNull('telephone')->orderByDesc(DB::raw('COALESCE(derniere_interaction_at, created_at)'))->limit($limite)
            ->get(['id', 'nom', 'telephone', 'whatsapp'])->map(fn (Client $c) => ['id' => $c->id, 'nom' => $c->nom, 'telephone' => $c->whatsapp ?: $c->telephone])->all();
    }

    /** Chemin (sans domaine) de la miniature : identique hors ligne et en ligne, donc mis en cache tel quel. */
    private function miniature(?string $image): ?string
    {
        if (! $image) {
            return null;
        }

        return parse_url(ResponsiveImage::url(IMG_PRODUCT_PATH . $image, 160), PHP_URL_PATH) ?: null;
    }
}
