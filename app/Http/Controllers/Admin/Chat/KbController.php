<?php

namespace App\Http\Controllers\Admin\Chat;

use App\Http\Controllers\Controller;
use App\Http\Requests\Chat\KbArticleRequest;
use App\Http\Requests\Chat\KbImportRequest;
use App\Models\Chat\ChatKbArticle;
use App\Models\Chat\ChatKbCategory;
use App\Services\Chat\AnswerComposer;
use App\Services\Chat\ChatSettings;
use App\Services\Chat\KbCsv;
use App\Services\Chat\Retriever;
use App\Support\Quote\QuoteServices;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Base de connaissances de l'assistant : liste filtrable, édition, duplication, publication, aperçu, import/export CSV. */
class KbController extends Controller
{
    public function index(Request $request)
    {
        $filtres = $request->validate([
            'q' => ['nullable', 'string', 'max:100'], 'categorie' => ['nullable', 'integer'], 'statut' => ['nullable', 'in:publie,brouillon'],
            'a_valider' => ['nullable', 'in:1'], 'nouvelle' => ['nullable', 'string', 'max:255'],
        ]);

        $articles = ChatKbArticle::with('categorie')
            ->when($filtres['q'] ?? null, fn ($q, $t) => $q->where(fn ($w) => $w->where('titre', 'like', '%' . $t . '%')->orWhere('question', 'like', '%' . $t . '%')->orWhere('reponse', 'like', '%' . $t . '%')))
            ->when($filtres['categorie'] ?? null, fn ($q, $c) => $q->where('categorie_id', $c))
            ->when($filtres['statut'] ?? null, fn ($q, $s) => $q->where('statut', $s))
            ->when($filtres['a_valider'] ?? null, fn ($q) => $q->where('a_valider', true))
            ->orderBy('ordre')->orderBy('id')->paginate(25)->withQueryString();

        return view('admin.pages.chat.kb', [
            'title' => 'Base de connaissances',
            'articles' => $articles,
            'categories' => ChatKbCategory::orderBy('ordre')->orderBy('nom')->get(),
            'filtres' => $filtres,
            'compteurs' => ['total' => ChatKbArticle::count(), 'a_valider' => ChatKbArticle::where('a_valider', true)->count(), 'brouillons' => ChatKbArticle::where('statut', 'brouillon')->count()],
            'services' => QuoteServices::options(),
            'actionsDispo' => ChatKbArticle::ACTIONS,
            'variables' => \App\Services\Chat\Placeholders::VARIABLES,
        ]);
    }

    public function store(KbArticleRequest $request)
    {
        ChatKbArticle::create($request->validated() + ['langue' => 'fr']);

        return back()->with('success', 'Article enregistré.');
    }

    public function update(KbArticleRequest $request, ChatKbArticle $article)
    {
        $article->update($request->validated());

        return back()->with('success', 'Article mis à jour.');
    }

    public function dupliquer(ChatKbArticle $article)
    {
        $copie = $article->replicate(['cle', 'utilisations', 'votes_utiles', 'votes_inutiles', 'relu_le']);
        $copie->titre = Str::limit($article->titre, 170, '') . ' (copie)';
        $copie->statut = 'brouillon';
        $copie->a_valider = true;
        $copie->save();

        return back()->with('success', 'Article dupliqué en brouillon.');
    }

    public function publication(ChatKbArticle $article)
    {
        $article->update(['statut' => $article->statut === 'publie' ? 'brouillon' : 'publie']);

        return back()->with('success', $article->statut === 'publie' ? 'Article publié.' : 'Article repassé en brouillon.');
    }

    public function relu(ChatKbArticle $article)
    {
        $article->update(['a_valider' => false, 'relu_le' => today()]);

        return back()->with('success', 'Article marqué comme relu.');
    }

    public function destroy(ChatKbArticle $article)
    {
        $article->delete();

        return back()->with('success', 'Article supprimé.');
    }

    /** Aperçu « ce que répondrait l'assistant » : réponse, boutons, cartes et score de confiance de chaque résultat. */
    public function tester(Request $request, Retriever $retriever, AnswerComposer $composer, ChatSettings $reglages)
    {
        $q = trim((string) $request->validate(['q' => ['required', 'string', 'max:500']])['q']);
        $hits = $retriever->search($q, 6);
        $reponse = $composer->composer($hits, $reglages->seuil());

        return response()->json([
            'seuil' => $reglages->seuil(),
            'resultats' => array_map(fn ($h) => ['type' => $h['type'], 'titre' => $h['titre'], 'score' => $h['score']], $hits),
            'reponse' => $reponse,
        ]);
    }

    public function export()
    {
        return response()->streamDownload(function () {
            $flux = fopen('php://output', 'w');
            app(KbCsv::class)->exporter($flux);
            fclose($flux);
        }, 'base-de-connaissances-' . now()->format('Y-m-d') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function modele()
    {
        return response()->streamDownload(function () {
            $flux = fopen('php://output', 'w');
            app(KbCsv::class)->modele($flux);
            fclose($flux);
        }, 'modele-base-de-connaissances.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function import(KbImportRequest $request, KbCsv $csv)
    {
        $rapport = $csv->importer($request->file('fichier')->getRealPath());

        if ($rapport['erreurs'] !== []) {
            $lignes = collect($rapport['erreurs'])->map(fn ($m, $n) => ($n ? 'Ligne ' . $n . ' : ' : '') . $m)->take(10)->implode(' ');

            return back()->with('error', 'Import refusé, rien n’a été enregistré. ' . $lignes);
        }

        return back()->with('success', $rapport['crees'] . ' article(s) créé(s), ' . $rapport['mis_a_jour'] . ' mis à jour. Ils sont marqués « à valider ».');
    }

    public function categorieStore(Request $request)
    {
        $nom = $request->validate(['nom' => ['required', 'string', 'max:120']])['nom'];
        ChatKbCategory::firstOrCreate(['slug' => Str::slug($nom) ?: 'categorie'], ['nom' => $nom, 'ordre' => ChatKbCategory::max('ordre') + 1]);

        return back()->with('success', 'Catégorie ajoutée.');
    }

    public function categorieDestroy(ChatKbCategory $categorie)
    {
        $categorie->delete();

        return back()->with('success', 'Catégorie supprimée (ses articles sont conservés sans catégorie).');
    }
}
