<?php

namespace App\Http\Controllers\Admin\Stock;

use App\Http\Controllers\Controller;
use App\Http\Requests\Stock\FournisseurRequest;
use App\Models\Stock\Article;
use App\Models\Stock\Fournisseur;
use Illuminate\Http\Request;

class FournisseurController extends Controller
{
    public function index(Request $request)
    {
        $q = is_string($request->query('q')) ? trim($request->query('q')) : '';
        $fournisseurs = Fournisseur::withCount(['prix as articles_count' => fn ($p) => $p->where('actif', true), 'bonsCommande'])
            ->when($q !== '', fn ($r) => $r->where(fn ($w) => $w->where('raison_sociale', 'like', '%' . addcslashes($q, '\\%_') . '%')->orWhere('contact', 'like', '%' . addcslashes($q, '\\%_') . '%')))
            ->when(in_array($request->query('actif'), ['0', '1'], true), fn ($r) => $r->where('actif', $request->query('actif') === '1'))
            ->orderBy('raison_sociale')->paginate(20)->withQueryString();

        return view('admin.pages.stock.fournisseurs.index', ['title' => 'Fournisseurs', 'fournisseurs' => $fournisseurs, 'q' => $q]);
    }

    public function create()
    {
        return view('admin.pages.stock.fournisseurs.form', ['title' => 'Nouveau fournisseur', 'fournisseur' => new Fournisseur(['actif' => true, 'pays' => 'Bénin'])]);
    }

    public function store(FournisseurRequest $request)
    {
        $fournisseur = Fournisseur::create($request->donnees());

        return redirect()->route('admin.stock.fournisseurs.show', $fournisseur)->with('success', 'Fournisseur créé. Ajoutez maintenant les articles qu’il vous vend, avec leurs prix.');
    }

    public function show(Fournisseur $fournisseur)
    {
        return view('admin.pages.stock.fournisseurs.show', [
            'title' => $fournisseur->raison_sociale,
            'fournisseur' => $fournisseur,
            'prix' => $fournisseur->prix()->with(['article:id,nom,reference,unite_achat_id,unite_stock_id', 'article.uniteAchat:id,symbole', 'article.uniteStock:id,symbole', 'historique'])->orderByDesc('actif')->get()->sortBy(fn ($p) => $p->article->nom)->values(),
            'bons' => $fournisseur->bonsCommande()->latest('id')->limit(10)->get(),
            'articlesDispo' => Article::where('actif', true)->orderBy('nom')->get(['id', 'nom', 'reference']),
        ]);
    }

    public function edit(Fournisseur $fournisseur)
    {
        return view('admin.pages.stock.fournisseurs.form', ['title' => 'Modifier le fournisseur', 'fournisseur' => $fournisseur]);
    }

    public function update(FournisseurRequest $request, Fournisseur $fournisseur)
    {
        $fournisseur->update($request->donnees());

        return redirect()->route('admin.stock.fournisseurs.show', $fournisseur)->with('success', 'Fournisseur mis à jour.');
    }

    /** Un fournisseur jamais utilisé se supprime ; sinon on le désactive (ses bons de commande et ses prix restent consultables). */
    public function destroy(Fournisseur $fournisseur)
    {
        if ($fournisseur->bonsCommande()->exists() || $fournisseur->prix()->exists()) {
            return back()->with('error', 'Ce fournisseur a des prix ou des bons de commande : désactivez-le plutôt que de le supprimer.');
        }
        $fournisseur->delete();

        return redirect()->route('admin.stock.fournisseurs.index')->with('success', 'Fournisseur supprimé.');
    }
}
