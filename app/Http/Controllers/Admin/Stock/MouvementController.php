<?php

namespace App\Http\Controllers\Admin\Stock;

use App\Http\Controllers\Controller;
use App\Http\Requests\Stock\MouvementRequest;
use App\Models\Stock\Article;
use App\Models\Stock\Emplacement;
use App\Models\Stock\Mouvement;
use App\Services\Stock\StockInsuffisantException;
use App\Services\Stock\StockService;
use App\Support\Stock\Qty;
use Illuminate\Http\Request;

class MouvementController extends Controller
{
    public function index(Request $request)
    {
        $filtres = array_filter($request->only(['article_id', 'type', 'emplacement_id', 'du', 'au']), 'is_string');
        $q = Mouvement::with(['article:id,nom,reference,unite_stock_id', 'article.uniteStock:id,symbole', 'emplacement:id,nom', 'utilisateur:id,name']);
        foreach (['article_id', 'type', 'emplacement_id'] as $champ) {
            if (! empty($filtres[$champ])) {
                $q->where($champ, $filtres[$champ]);
            }
        }
        if (! empty($filtres['du'])) {
            $q->where('date_mouvement', '>=', $filtres['du'] . ' 00:00:00');
        }
        if (! empty($filtres['au'])) {
            $q->where('date_mouvement', '<=', $filtres['au'] . ' 23:59:59');
        }

        return view('admin.pages.stock.mouvements.index', [
            'title' => 'Mouvements de stock',
            'articleModale' => old('article_id') ? Article::find(old('article_id')) : null,
            'articleFiltre' => ! empty($filtres['article_id']) ? Article::find($filtres['article_id']) : null,
            'filtres' => $filtres,
            'mouvements' => $q->latest('date_mouvement')->latest('id')->paginate(30)->withQueryString(),
            'emplacements' => Emplacement::where('actif', true)->orderBy('nom')->get(['id', 'nom']),
        ]);
    }

    public function store(MouvementRequest $request, StockService $stock)
    {
        $v = $request->validated();
        $options = ['reference' => $v['reference'] ?? null, 'motif' => $v['motif'] ?? null, 'user_id' => $request->user()->id];
        $quantite = Qty::norm($v['quantite']);

        try {
            match ($v['operation']) {
                'entree' => $stock->entree($v['article_id'], $v['emplacement_id'], $quantite, $v['type'], $options + ['cout' => $v['cout'] ?? null]),
                'sortie' => $stock->sortie($v['article_id'], $v['emplacement_id'], $quantite, $v['type'], $options),
                'transfert' => $stock->transferer($v['article_id'], $v['emplacement_id'], (int) $v['emplacement_vers_id'], $quantite, $options),
                'ajustement' => $stock->ajusterVers($v['article_id'], $v['emplacement_id'], $quantite, $options + ['reference' => $v['reference'] ?? 'Ajustement manuel']),
            };
        } catch (StockInsuffisantException $e) {
            return back()->withInput()->withErrors(['quantite' => $e->getMessage()])->with('error', $e->getMessage());
        }

        return back()->with('success', 'Mouvement enregistré dans le journal.');
    }
}
