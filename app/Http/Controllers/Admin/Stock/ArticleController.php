<?php

namespace App\Http\Controllers\Admin\Stock;

use App\Http\Controllers\Controller;
use App\Http\Requests\Stock\ArticleRequest;
use App\Models\Admin\Product;
use App\Models\Stock\Article;
use App\Models\Stock\Categorie;
use App\Models\Stock\Emplacement;
use App\Models\Stock\Fournisseur;
use App\Models\Stock\Niveau;
use App\Models\Stock\NomenclatureLigne;
use App\Models\Stock\Unite;
use App\Services\Stock\ArticleCsv;
use App\Support\Stock\Qty;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class ArticleController extends Controller
{
    private const FILTRES = ['q', 'type', 'categorie_id', 'emplacement_id', 'etat', 'actif', 'tri', 'sens'];

    private const TRIS = ['nom', 'reference', 'stock_total', 'cmp'];

    public function index(Request $request)
    {
        $filtres = array_filter($request->only(self::FILTRES), 'is_string');

        return view('admin.pages.stock.articles.index', [
            'title' => 'Articles de stock',
            'articleModale' => old('article_id') ? Article::find(old('article_id')) : null,
            'filtres' => $filtres,
            'articles' => $this->requete($filtres)->paginate(20)->withQueryString(),
            'categories' => Categorie::orderBy('nom')->get(['id', 'nom']),
            'emplacements' => Emplacement::where('actif', true)->orderBy('nom')->get(['id', 'nom']),
            'compteurs' => collect(array_keys(Article::ETATS))->mapWithKeys(fn ($etat) => [$etat => Article::where('actif', true)->etat($etat)->count()]),
        ]);
    }

    public function export(Request $request, ArticleCsv $csv)
    {
        return $csv->exporter($this->requete(array_filter($request->only(self::FILTRES), 'is_string')), 'articles-stock-' . now()->format('Y-m-d') . '.csv');
    }

    public function create()
    {
        return view('admin.pages.stock.articles.form', $this->donneesFormulaire(new Article(['actif' => true, 'type' => 'matiere_premiere', 'coefficient_achat' => 1]), 'Nouvel article'));
    }

    public function store(ArticleRequest $request)
    {
        $article = Article::create($request->donnees() + ['image' => $this->enregistrerImage($request, null)]);

        return redirect()->route('admin.stock.articles.show', $article)->with('success', 'Article créé. Enregistrez maintenant son stock initial avec un mouvement d’entrée ou un inventaire.');
    }

    public function show(Article $article)
    {
        $article->load(['categorie', 'uniteStock', 'uniteAchat', 'produit:id,fr_Product_Name,en_Product_Name', 'niveaux.emplacement', 'fournisseurs.fournisseur', 'fournisseurs.historique', 'nomenclature.lignes.composant.uniteStock']);
        $total = Qty::norm((string) $article->niveaux->sum('quantite'));

        return view('admin.pages.stock.articles.show', [
            'title' => $article->nom,
            'article' => $article,
            'articleModale' => $article,
            'total' => $total,
            'etat' => $article->etatPour($total),
            'emplacements' => Emplacement::where('actif', true)->orderBy('nom')->get(['id', 'nom']),
            'mouvements' => $article->mouvements()->with(['emplacement:id,nom', 'utilisateur:id,name'])->latest('date_mouvement')->latest('id')->paginate(15, ['*'], 'mv')->withQueryString(),
            'fournisseursDispo' => Fournisseur::where('actif', true)->orderBy('raison_sociale')->get(['id', 'raison_sociale']),
            'utilisations' => NomenclatureLigne::with('nomenclature.article:id,nom,reference')->where('composant_id', $article->id)->get(),
        ]);
    }

    public function edit(Article $article)
    {
        return view('admin.pages.stock.articles.form', $this->donneesFormulaire($article, 'Modifier l’article'));
    }

    public function update(ArticleRequest $request, Article $article)
    {
        $article->update($request->donnees() + ['image' => $this->enregistrerImage($request, $article)]);

        return redirect()->route('admin.stock.articles.show', $article)->with('success', 'Article mis à jour.');
    }

    /** Seuil minimum propre à chaque emplacement (vide = pas d'alerte pour cet emplacement). */
    public function seuils(Request $request, Article $article)
    {
        $valeurs = $request->validate([
            'seuils' => ['required', 'array'],
            'seuils.*' => ['nullable', 'regex:/^\d{1,11}([.,]\d{1,3})?$/'],
        ], ['seuils.*.regex' => 'Seuil invalide : nombre positif, 3 décimales au plus.'])['seuils'];
        foreach (Emplacement::whereIn('id', array_keys($valeurs))->pluck('id') as $emplacementId) {
            $saisie = $valeurs[$emplacementId];
            Niveau::updateOrCreate(
                ['article_id' => $article->id, 'emplacement_id' => $emplacementId],
                ['seuil_minimum' => $saisie === null || trim($saisie) === '' ? null : Qty::norm($saisie)]
            );
        }

        return back()->with('success', 'Seuils par emplacement enregistrés.');
    }

    /** Un article jamais utilisé se supprime ; sinon on le désactive pour garder le journal cohérent. */
    public function destroy(Article $article)
    {
        $this->authorize('delete', $article);
        if ($article->fournisseurs()->exists() || $article->nomenclature()->exists()) {
            return back()->with('error', 'Cet article a des prix fournisseur ou une nomenclature : désactivez-le plutôt que de le supprimer.');
        }
        $article->delete();

        return redirect()->route('admin.stock.articles.index')->with('success', 'Article supprimé.');
    }

    /** @param array<string, string> $filtres */
    private function requete(array $filtres)
    {
        $q = Article::query()->avecTotal()->with(['categorie:id,nom', 'uniteStock:id,symbole']);
        if (! empty($filtres['q'])) {
            $motif = '%' . addcslashes($filtres['q'], '\\%_') . '%';
            $q->where(fn ($w) => $w->where('nom', 'like', $motif)->orWhere('reference', 'like', $motif));
        }
        foreach (['type', 'categorie_id'] as $champ) {
            if (! empty($filtres[$champ])) {
                $q->where($champ, $filtres[$champ]);
            }
        }
        if (! empty($filtres['emplacement_id'])) {
            $q->whereHas('niveaux', fn ($n) => $n->where('emplacement_id', $filtres['emplacement_id'])->where('quantite', '>', 0));
        }
        if (! empty($filtres['etat']) && isset(Article::ETATS[$filtres['etat']])) {
            $q->etat($filtres['etat']);
        }
        if (isset($filtres['actif']) && in_array($filtres['actif'], ['0', '1'], true)) {
            $q->where('actif', $filtres['actif'] === '1');
        }
        $tri = in_array($filtres['tri'] ?? '', self::TRIS, true) ? $filtres['tri'] : 'nom';

        return $q->orderBy($tri, ($filtres['sens'] ?? 'asc') === 'desc' ? 'desc' : 'asc')->orderBy('id');
    }

    private function donneesFormulaire(Article $article, string $titre): array
    {
        return [
            'title' => $titre,
            'article' => $article,
            'categories' => Categorie::orderBy('nom')->get(['id', 'nom']),
            'unites' => Unite::orderBy('libelle')->get(['id', 'libelle', 'symbole']),
            'produits' => Product::orderBy('fr_Product_Name')->get(['id', 'fr_Product_Name', 'en_Product_Name']),
        ];
    }

    private function enregistrerImage(ArticleRequest $request, ?Article $article): ?string
    {
        if (! $request->hasFile('image')) {
            return $article?->image;
        }
        $dossier = public_path('uploaded_files/stock');
        File::ensureDirectoryExists($dossier);
        $nom = Str::uuid() . '.' . $request->file('image')->extension();
        $request->file('image')->move($dossier, $nom);
        if ($article?->image) {
            File::delete($dossier . '/' . basename($article->image));
        }

        return $nom;
    }
}
