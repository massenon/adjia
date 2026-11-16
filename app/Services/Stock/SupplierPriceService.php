<?php

namespace App\Services\Stock;

use App\Models\Stock\Article;
use App\Models\Stock\Fournisseur;
use App\Models\Stock\FournisseurArticle;
use App\Models\Stock\PrixHistorique;
use Illuminate\Support\Facades\DB;

/** Prix d'achat par fournisseur (FCFA entiers, par unité d'achat) avec historique conservé à chaque changement. */
class SupplierPriceService
{
    /**
     * Crée ou met à jour le prix d'un article chez un fournisseur. Un nouveau prix (ou un changement de prix)
     * ajoute une ligne à l'historique ; marquer un fournisseur « préféré » retire ce statut aux autres.
     */
    public function definir(Article $article, Fournisseur $fournisseur, array $donnees, ?int $userId = null): FournisseurArticle
    {
        return DB::transaction(function () use ($article, $fournisseur, $donnees, $userId) {
            $ligne = FournisseurArticle::where('article_id', $article->id)->where('fournisseur_id', $fournisseur->id)->lockForUpdate()->first()
                ?? new FournisseurArticle(['article_id' => $article->id, 'fournisseur_id' => $fournisseur->id]);
            $prix = (int) $donnees['prix_unitaire'];
            $prixChange = ! $ligne->exists || (int) $ligne->prix_unitaire !== $prix;

            $ligne->fill([
                'reference_fournisseur' => $donnees['reference_fournisseur'] ?? null,
                'prix_unitaire' => $prix,
                'quantite_minimale' => $donnees['quantite_minimale'] ?? 0,
                'delai_jours' => $donnees['delai_jours'] ?? null,
                'valide_jusqu_au' => $donnees['valide_jusqu_au'] ?? null,
                'prefere' => (bool) ($donnees['prefere'] ?? false),
                'actif' => (bool) ($donnees['actif'] ?? true),
            ])->save();

            if ($prixChange) {
                PrixHistorique::create(['fournisseur_article_id' => $ligne->id, 'prix_unitaire' => $prix, 'utilisateur_id' => $userId]);
            }
            if ($ligne->prefere) {
                FournisseurArticle::where('article_id', $article->id)->where('id', '!=', $ligne->id)->update(['prefere' => false]);
            }

            return $ligne;
        });
    }

    /**
     * Prix retenu pour un réapprovisionnement : fournisseur préféré actif et en cours de validité, à défaut le moins cher.
     *
     * @param \Illuminate\Support\Collection<int, FournisseurArticle> $prix prix déjà chargés de l'article (relation fournisseurs.fournisseur)
     */
    public function retenu($prix): ?FournisseurArticle
    {
        $valables = $prix->filter(fn (FournisseurArticle $p) => $p->actif && ! $p->estExpire() && $p->fournisseur?->actif);

        return $valables->firstWhere('prefere', true) ?? $valables->sortBy('prix_unitaire')->first();
    }
}
