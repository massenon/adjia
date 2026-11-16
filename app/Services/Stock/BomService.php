<?php

namespace App\Services\Stock;

use App\Models\Stock\Article;
use App\Models\Stock\Nomenclature;
use App\Models\Stock\NomenclatureLigne;
use App\Support\Stock\Qty;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Nomenclatures de fabrication : matières et quantités par UNE unité de produit fini, avec perte en %. */
class BomService
{
    /**
     * @param array{nom: string, notes?: ?string, actif?: bool} $donnees
     * @param array<int, array{composant_id: int, quantite: string, perte_pct?: string}> $lignes
     */
    public function enregistrer(Article $fini, array $donnees, array $lignes): Nomenclature
    {
        if ($lignes === []) {
            throw ValidationException::withMessages(['lignes' => 'Ajoutez au moins une matière.']);
        }
        $ids = array_column($lignes, 'composant_id');
        if (count($ids) !== count(array_unique($ids))) {
            throw ValidationException::withMessages(['lignes' => 'Une matière ne peut apparaître qu’une seule fois.']);
        }
        if (in_array($fini->id, $ids, false)) {
            throw ValidationException::withMessages(['lignes' => 'Un article ne peut pas entrer dans sa propre nomenclature.']);
        }
        foreach ($ids as $id) {
            if ($this->contient((int) $id, $fini->id)) {
                throw ValidationException::withMessages(['lignes' => 'Cette nomenclature créerait une boucle (un composant se fabrique à partir de ce produit).']);
            }
        }

        return DB::transaction(function () use ($fini, $donnees, $lignes) {
            $nomenclature = Nomenclature::updateOrCreate(['article_id' => $fini->id], [
                'nom' => $donnees['nom'], 'notes' => $donnees['notes'] ?? null, 'actif' => $donnees['actif'] ?? true,
            ]);
            $nomenclature->lignes()->delete();
            foreach ($lignes as $ligne) {
                $nomenclature->lignes()->create([
                    'composant_id' => $ligne['composant_id'],
                    'quantite' => Qty::norm($ligne['quantite']),
                    'perte_pct' => $ligne['perte_pct'] ?? 0,
                ]);
            }

            return $nomenclature;
        });
    }

    /**
     * Matières nécessaires pour fabriquer $quantite unités : quantité × quantité unitaire × (1 + perte %), arrondie à 3 décimales.
     *
     * @return array<int, array{composant_id: int, article: Article, quantite: string, perte_pct: string}>
     */
    public function besoins(Nomenclature $nomenclature, string $quantite): array
    {
        $quantite = Qty::norm($quantite);

        return $nomenclature->lignes()->with('composant.uniteStock')->get()->map(fn (NomenclatureLigne $l) => [
            'composant_id' => $l->composant_id,
            'article' => $l->composant,
            'perte_pct' => (string) $l->perte_pct,
            'quantite' => Qty::arrondir(bcdiv(bcmul(bcmul($quantite, (string) $l->quantite, 8), bcadd('100', (string) $l->perte_pct, 2), 8), '100', 8)),
        ])->all();
    }

    /** Coût de revient estimé d'une unité, au CMP actuel des matières (FCFA). */
    public function coutUnitaire(Nomenclature $nomenclature): int
    {
        return array_sum(array_map(fn ($b) => Qty::valeur($b['quantite'], $b['article']->cmp), $this->besoins($nomenclature, '1')));
    }

    /** Vrai si $recherche est un composant (direct ou indirect) de la nomenclature de $articleId. */
    private function contient(int $articleId, int $recherche, int $profondeur = 0): bool
    {
        if ($articleId === $recherche) {
            return true;
        }
        if ($profondeur > 10) {
            return false;
        }
        $enfants = NomenclatureLigne::whereHas('nomenclature', fn ($q) => $q->where('article_id', $articleId))->pluck('composant_id');

        return $enfants->contains(fn ($id) => $this->contient((int) $id, $recherche, $profondeur + 1));
    }
}
