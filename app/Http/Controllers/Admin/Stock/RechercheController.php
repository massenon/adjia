<?php

namespace App\Http\Controllers\Admin\Stock;

use App\Http\Controllers\Controller;
use App\Models\Stock\Article;
use App\Models\Stock\FournisseurArticle;
use App\Support\Stock\Qty;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Recherche JSON des articles pour les listes déroulantes (mouvements, bons de commande, nomenclatures). */
class RechercheController extends Controller
{
    public function articles(Request $request): JsonResponse
    {
        $motif = '%' . addcslashes(trim((string) $request->query('q')), '\\%_') . '%';
        $articles = Article::where('actif', true)->with(['uniteStock:id,symbole', 'uniteAchat:id,symbole'])
            ->where(fn ($w) => $w->where('nom', 'like', $motif)->orWhere('reference', 'like', $motif))
            ->when($request->query('type') === 'composants', fn ($q) => $q->where('type', '!=', 'produit_fini'))
            ->orderBy('nom')->limit(20)->get();

        $fournisseurId = (int) $request->query('fournisseur_id');
        $prix = $fournisseurId ? FournisseurArticle::where('fournisseur_id', $fournisseurId)->where('actif', true)->whereIn('article_id', $articles->pluck('id'))->get()->keyBy('article_id') : collect();

        return response()->json(['results' => $articles->map(fn (Article $a) => [
            'id' => $a->id,
            'text' => $a->nom . ' (' . $a->reference . ')',
            'unite' => ($a->uniteAchat ?? $a->uniteStock)->symbole,
            'prix' => $prix[$a->id]->prix_unitaire ?? null,
            'quantite_minimale' => isset($prix[$a->id]) ? Qty::format($prix[$a->id]->quantite_minimale) : null,
        ])]);
    }
}
