<?php

namespace App\Http\Controllers\Admin\Stock;

use App\Http\Controllers\Controller;
use App\Http\Requests\Stock\NomenclatureRequest;
use App\Models\Stock\Article;
use App\Models\Stock\Nomenclature;
use App\Services\Stock\BomService;
use App\Support\Stock\Qty;

class NomenclatureController extends Controller
{
    public function index(BomService $bom)
    {
        $nomenclatures = Nomenclature::with(['article:id,nom,reference', 'lignes'])->orderBy('nom')->paginate(20);

        return view('admin.pages.stock.nomenclatures.index', [
            'title' => 'Nomenclatures de fabrication',
            'nomenclatures' => $nomenclatures,
            'couts' => $nomenclatures->mapWithKeys(fn (Nomenclature $n) => [$n->id => $bom->coutUnitaire($n)]),
        ]);
    }

    public function create()
    {
        return view('admin.pages.stock.nomenclatures.form', $this->donnees(new Nomenclature(['actif' => true]), 'Nouvelle nomenclature', []));
    }

    public function store(NomenclatureRequest $request, BomService $bom)
    {
        $bom->enregistrer(Article::findOrFail($request->input('article_id')), $request->safe()->only(['nom', 'notes']) + ['actif' => $request->boolean('actif')], $request->lignes());

        return redirect()->route('admin.stock.nomenclatures.index')->with('success', 'Nomenclature enregistrée.');
    }

    public function edit(Nomenclature $nomenclature)
    {
        $nomenclature->load('lignes.composant');
        $lignes = $nomenclature->lignes->map(fn ($l) => [
            'composant_id' => $l->composant_id, 'designation' => $l->composant->nom . ' (' . $l->composant->reference . ')',
            'quantite' => Qty::format($l->quantite), 'perte_pct' => Qty::format($l->perte_pct),
        ])->all();

        return view('admin.pages.stock.nomenclatures.form', $this->donnees($nomenclature, 'Modifier la nomenclature', $lignes));
    }

    public function update(NomenclatureRequest $request, Nomenclature $nomenclature, BomService $bom)
    {
        $bom->enregistrer($nomenclature->article, $request->safe()->only(['nom', 'notes']) + ['actif' => $request->boolean('actif')], $request->lignes());

        return redirect()->route('admin.stock.nomenclatures.index')->with('success', 'Nomenclature mise à jour.');
    }

    public function destroy(Nomenclature $nomenclature)
    {
        $nomenclature->delete();

        return redirect()->route('admin.stock.nomenclatures.index')->with('success', 'Nomenclature supprimée.');
    }

    private function donnees(Nomenclature $nomenclature, string $titre, array $lignes): array
    {
        $lignes = old('lignes', $lignes);

        return [
            'title' => $titre,
            'nomenclature' => $nomenclature,
            'lignes' => $lignes,
            'noms' => Article::whereIn('id', array_filter(array_column($lignes, 'composant_id')))->get(['id', 'nom', 'reference'])->mapWithKeys(fn ($a) => [$a->id => $a->nom . ' (' . $a->reference . ')'])->all(),
            'articles' => Article::where('actif', true)->whereIn('type', ['produit_fini'])->orderBy('nom')->get(['id', 'nom', 'reference']),
            'articleFini' => $nomenclature->exists ? $nomenclature->article : null,
        ];
    }
}
