<?php

namespace App\Services\Stock;

use App\Models\Stock\Article;
use App\Models\Stock\Mouvement;
use App\Support\Stock\Qty;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Point d'entrée unique de toutes les variations de stock : chaque appel écrit UN mouvement dans le journal
 * (append-only) et met à jour le niveau de l'emplacement dans la même transaction, sous verrou.
 *
 * Options ($o) : cout (FCFA par unité de stock, entrées valorisées), reference, motif, user_id, date,
 * cle (idempotence : rejouer la même clé renvoie le mouvement existant sans rien écrire), groupe.
 */
class StockService
{
    public function __construct(
        private StockLevelRepository $niveaux,
        private ValuationService $valorisation,
        private StockSettings $reglages,
    ) {
    }

    public function entree(int $articleId, int $emplacementId, string $quantite, string $type = Mouvement::ENTREE_ACHAT, array $o = []): Mouvement
    {
        return $this->enregistrer($articleId, $emplacementId, $type, Qty::norm($quantite), $o);
    }

    public function sortie(int $articleId, int $emplacementId, string $quantite, string $type = Mouvement::SORTIE_FABRICATION, array $o = []): Mouvement
    {
        return $this->enregistrer($articleId, $emplacementId, $type, Qty::neg(Qty::norm($quantite)), $o);
    }

    /** @return array{0: Mouvement, 1: Mouvement} mouvement de sortie puis d'entrée, liés par un même groupe */
    public function transferer(int $articleId, int $depuisId, int $versId, string $quantite, array $o = []): array
    {
        if ($depuisId === $versId) {
            throw new InvalidArgumentException('Les emplacements de départ et d’arrivée doivent être différents.');
        }
        $quantite = Qty::norm($quantite);
        $o['groupe'] ??= (string) Str::uuid();
        $cle = $o['cle'] ?? null;

        return DB::transaction(fn () => [
            $this->enregistrer($articleId, $depuisId, Mouvement::TRANSFERT, Qty::neg($quantite), array_merge($o, ['cle' => $cle ? $cle . ':sortie' : null])),
            $this->enregistrer($articleId, $versId, Mouvement::TRANSFERT, $quantite, array_merge($o, ['cle' => $cle ? $cle . ':entree' : null])),
        ]);
    }

    /** Ramène le niveau d'un emplacement à la quantité comptée ; null si rien ne change. */
    public function ajusterVers(int $articleId, int $emplacementId, string $quantiteCible, array $o = []): ?Mouvement
    {
        $cible = Qty::norm($quantiteCible);

        return DB::transaction(function () use ($articleId, $emplacementId, $cible, $o) {
            Article::whereKey($articleId)->lockForUpdate()->firstOrFail();
            $ecart = Qty::sub($cible, (string) $this->niveaux->verrouiller($articleId, $emplacementId)->quantite);

            return Qty::cmp($ecart, '0') === 0 ? null : $this->enregistrer($articleId, $emplacementId, Mouvement::AJUSTEMENT, $ecart, $o);
        });
    }

    /** Quantité signée : positive pour une entrée, négative pour une sortie. */
    public function enregistrer(int $articleId, int $emplacementId, string $type, string $quantite, array $o = []): Mouvement
    {
        $sens = Mouvement::TYPES[$type][1] ?? throw new InvalidArgumentException('Type de mouvement inconnu.');
        $quantite = Qty::norm($quantite);
        if (Qty::cmp($quantite, '0') === 0 || ($sens === 1 && Qty::estNegatif($quantite)) || ($sens === -1 && Qty::estPositif($quantite))) {
            throw new InvalidArgumentException('La quantité doit être non nulle et cohérente avec le type de mouvement.');
        }

        return DB::transaction(function () use ($articleId, $emplacementId, $type, $quantite, $o) {
            // Le verrou de l'article sérialise toutes les écritures le concernant (niveaux, CMP) : pas d'interblocage.
            $article = Article::whereKey($articleId)->lockForUpdate()->firstOrFail();
            $cle = $o['cle'] ?? null;
            if ($cle !== null && ($existant = Mouvement::where('cle_idempotence', $cle)->first())) {
                return $existant;
            }

            $niveau = $this->niveaux->verrouiller($articleId, $emplacementId);
            $nouveau = Qty::add((string) $niveau->quantite, $quantite);
            if (Qty::estNegatif($nouveau) && ! $this->reglages->autoriserNegatif()) {
                throw new StockInsuffisantException(Qty::format($niveau->quantite), Qty::format(Qty::neg($quantite)), $article->nom);
            }

            $cout = $article->cmp;
            if (in_array($type, Mouvement::TYPES_VALORISES, true)) {
                $cout = (int) ($o['cout'] ?? $article->cmp);
                $article->forceFill(['cmp' => $this->valorisation->nouveauCmp($article->cmp, $this->niveaux->total($articleId), $quantite, $cout)])->save();
            }
            $this->niveaux->ecrire($niveau, $nouveau);

            return Mouvement::create([
                'article_id' => $articleId,
                'emplacement_id' => $emplacementId,
                'type' => $type,
                'quantite' => $quantite,
                'solde_apres' => $nouveau,
                'cout_unitaire' => $cout,
                'reference_document' => $o['reference'] ?? null,
                'cle_idempotence' => $cle,
                'groupe_transfert' => $o['groupe'] ?? null,
                'utilisateur_id' => $o['user_id'] ?? null,
                'motif' => isset($o['motif']) ? Str::limit((string) $o['motif'], 255, '') : null,
                'date_mouvement' => $o['date'] ?? now(),
            ]);
        });
    }
}
