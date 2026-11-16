<?php

namespace App\Services\Stock;

use App\Models\Stock\Article;
use App\Models\Stock\Mouvement;
use App\Models\Stock\Niveau;
use App\Models\Stock\OrdreFabrication;
use App\Services\Facturation\NumberingService;
use App\Support\Stock\Qty;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Ordres de fabrication. À la validation (numéro OF-AAAA-0001 attribué à ce moment), les matières de la nomenclature
 * sortent du stock de l'emplacement choisi, toutes ensemble ou pas du tout. Si l'article fini est suivi en stock, il entre
 * au coût de revient des matières consommées.
 */
class ManufacturingService
{
    public function __construct(
        private BomService $nomenclatures,
        private StockService $stock,
        private NumberingService $numerotation,
        private StockSettings $reglages,
    ) {
    }

    /** @param array{article_id: int, emplacement_id: int, quantite: string, commande_id?: ?int, document_id?: ?int, date_prevue?: ?string, notes?: ?string} $donnees */
    public function creer(array $donnees, ?int $userId): OrdreFabrication
    {
        $article = Article::with('nomenclature')->findOrFail($donnees['article_id']);
        if ($article->nomenclature === null || ! $article->nomenclature->actif) {
            throw ValidationException::withMessages(['article_id' => 'Cet article n’a pas de nomenclature active.']);
        }

        return OrdreFabrication::create([
            'article_id' => $article->id,
            'emplacement_id' => $donnees['emplacement_id'],
            'quantite' => Qty::norm($donnees['quantite']),
            'commande_id' => $donnees['commande_id'] ?? null,
            'document_id' => $donnees['document_id'] ?? null,
            'date_prevue' => $donnees['date_prevue'] ?? null,
            'notes' => $donnees['notes'] ?? null,
            'cree_par' => $userId,
        ]);
    }

    /**
     * Matières manquantes pour un ordre : liste « Matière : disponible X, nécessaire Y » (vide si tout est disponible).
     *
     * @return array<int, string>
     */
    public function manques(OrdreFabrication $ordre): array
    {
        $besoins = $this->nomenclatures->besoins($ordre->article->nomenclature, (string) $ordre->quantite);
        $niveaux = Niveau::where('emplacement_id', $ordre->emplacement_id)->whereIn('article_id', array_column($besoins, 'composant_id'))->pluck('quantite', 'article_id');

        $manques = [];
        foreach ($besoins as $b) {
            $disponible = Qty::norm((string) ($niveaux[$b['composant_id']] ?? '0'));
            if (Qty::cmp($disponible, $b['quantite']) < 0 && ! $this->reglages->autoriserNegatif()) {
                $manques[] = $b['article']->nom . ' : ' . Qty::format($disponible) . ' disponible, ' . Qty::format($b['quantite']) . ' nécessaire';
            }
        }

        return $manques;
    }

    public function valider(OrdreFabrication $ordre, ?int $userId): OrdreFabrication
    {
        return DB::transaction(function () use ($ordre, $userId) {
            $ordre = OrdreFabrication::with('article.nomenclature')->whereKey($ordre->id)->lockForUpdate()->firstOrFail();
            if (! $ordre->estBrouillon()) {
                throw ValidationException::withMessages(['statut' => 'Seul un brouillon peut être validé.']);
            }
            if ($manques = $this->manques($ordre)) {
                throw ValidationException::withMessages(['stock' => 'Matières insuffisantes : ' . implode(' ; ', $manques) . '.']);
            }

            $numero = $this->numerotation->prochain('of', null, $this->reglages->get('prefixe_of'))['numero'];
            $coutTotal = 0;
            foreach ($this->nomenclatures->besoins($ordre->article->nomenclature, (string) $ordre->quantite) as $b) {
                $mouvement = $this->stock->sortie($b['composant_id'], $ordre->emplacement_id, $b['quantite'], Mouvement::SORTIE_FABRICATION, [
                    'reference' => $numero, 'motif' => 'Fabrication ' . $ordre->article->nom, 'user_id' => $userId, 'cle' => 'of:' . $ordre->id . ':c:' . $b['composant_id'],
                ]);
                $ordre->lignes()->create(['composant_id' => $b['composant_id'], 'quantite' => $b['quantite'], 'cout_unitaire' => $mouvement->cout_unitaire]);
                $coutTotal += Qty::valeur($b['quantite'], (int) $mouvement->cout_unitaire);
            }

            if ($ordre->article->suivre_ventes) {
                $this->stock->entree($ordre->article_id, $ordre->emplacement_id, (string) $ordre->quantite, Mouvement::ENTREE_FABRICATION, [
                    'cout' => (int) bcadd(bcdiv((string) $coutTotal, (string) $ordre->quantite, 6), '0.5', 0),
                    'reference' => $numero, 'motif' => 'Produit fini fabriqué', 'user_id' => $userId, 'cle' => 'of:' . $ordre->id . ':fini',
                ]);
            }
            $ordre->forceFill(['numero' => $numero, 'statut' => OrdreFabrication::VALIDE, 'valide_par' => $userId, 'valide_le' => now()])->save();

            return $ordre;
        });
    }

    public function annuler(OrdreFabrication $ordre): void
    {
        if (! $ordre->estBrouillon()) {
            throw ValidationException::withMessages(['statut' => 'Un ordre validé a déjà consommé les matières : corrigez par des mouvements de stock.']);
        }
        $ordre->forceFill(['statut' => OrdreFabrication::ANNULE])->save();
    }
}
