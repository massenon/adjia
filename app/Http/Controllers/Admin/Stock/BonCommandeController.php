<?php

namespace App\Http\Controllers\Admin\Stock;

use App\Http\Controllers\Controller;
use App\Http\Requests\Stock\BonCommandeRequest;
use App\Models\Stock\Article;
use App\Models\Stock\BonCommande;
use App\Models\Stock\Emplacement;
use App\Models\Stock\Fournisseur;
use App\Services\Stock\PurchaseOrderService;
use App\Services\Stock\StockSettings;
use App\Support\Stock\Qty;
use Illuminate\Http\Request;

class BonCommandeController extends Controller
{
    private const PAR_PAGE = 20;

    public function index(Request $request)
    {
        $statut = is_string($request->query('statut')) ? $request->query('statut') : '';
        $q = is_string($request->query('q')) ? trim($request->query('q')) : '';
        $base = BonCommande::query()->when($q !== '', fn ($r) => $r->where(fn ($w) => $w->where('numero', 'like', '%' . addcslashes($q, '\\%_') . '%')
            ->orWhereHas('fournisseur', fn ($f) => $f->where('raison_sociale', 'like', '%' . addcslashes($q, '\\%_') . '%'))));
        $enRetard = fn ($r) => $r->whereIn('statut', [BonCommande::ENVOYE, BonCommande::PARTIEL])->whereDate('date_livraison_prevue', '<', today());

        $compteurs = (clone $base)->selectRaw('statut, COUNT(*) AS total')->groupBy('statut')->pluck('total', 'statut');
        $liste = (clone $base)->with('fournisseur:id,raison_sociale')->latest('id');
        if ($statut === 'en_retard') {
            $enRetard($liste);
        } elseif (isset(BonCommande::STATUTS[$statut])) {
            $liste->where('statut', $statut);
        }

        return view('admin.pages.stock.bons.index', [
            'title' => 'Bons de commande',
            'statut' => $statut,
            'q' => $q,
            'bons' => $liste->paginate(self::PAR_PAGE)->withQueryString(),
            'compteurs' => $compteurs,
            'total' => $compteurs->sum(),
            'enRetard' => $enRetard(clone $base)->count(),
        ]);
    }

    public function create(Request $request, StockSettings $reglages)
    {
        $bon = new BonCommande(['fournisseur_id' => (int) $request->query('fournisseur_id') ?: null, 'conditions' => $reglages->get('conditions_bc'),
            'emplacement_id' => Emplacement::where('par_defaut', true)->value('id')]);

        return view('admin.pages.stock.bons.form', $this->donneesFormulaire($bon, 'Nouveau bon de commande', []));
    }

    public function store(BonCommandeRequest $request, PurchaseOrderService $service)
    {
        $bon = $service->enregistrer(null, $request->entete(), $request->lignes(), $request->user()->id);

        return redirect()->route('admin.stock.bons.show', $bon)->with('success', 'Brouillon enregistré. Vérifiez-le puis émettez-le pour lui attribuer son numéro.');
    }

    public function show(BonCommande $bon, PurchaseOrderService $service)
    {
        $bon->load(['fournisseur', 'emplacement', 'lignes.article.uniteStock']);

        return view('admin.pages.stock.bons.show', [
            'title' => 'Bon de commande ' . $bon->reference(),
            'bon' => $bon,
            'emplacements' => Emplacement::where('actif', true)->orderBy('nom')->get(['id', 'nom', 'par_defaut']),
            'lienWhatsapp' => $bon->numero ? $service->lienWhatsapp($bon) : null,
            'jeton' => bin2hex(random_bytes(8)),
        ]);
    }

    public function edit(BonCommande $bon)
    {
        $this->authorize('update', $bon);
        $bon->load('lignes.article.uniteAchat');
        $lignes = $bon->lignes->map(fn ($l) => [
            'article_id' => $l->article_id, 'designation' => $l->article->nom . ' (' . $l->article->reference . ')', 'unite' => $l->unite,
            'quantite' => Qty::format($l->quantite_commandee), 'prix_unitaire' => $l->prix_unitaire,
        ])->all();

        return view('admin.pages.stock.bons.form', $this->donneesFormulaire($bon, 'Modifier le brouillon', $lignes));
    }

    public function update(BonCommandeRequest $request, BonCommande $bon, PurchaseOrderService $service)
    {
        $this->authorize('update', $bon);
        $service->enregistrer($bon, $request->entete(), $request->lignes(), $request->user()->id);

        return redirect()->route('admin.stock.bons.show', $bon)->with('success', 'Brouillon mis à jour.');
    }

    public function destroy(BonCommande $bon, PurchaseOrderService $service)
    {
        $this->authorize('delete', $bon);
        $service->supprimerBrouillon($bon);

        return redirect()->route('admin.stock.bons.index')->with('success', 'Brouillon supprimé.');
    }

    private function donneesFormulaire(BonCommande $bon, string $titre, array $lignes): array
    {
        return [
            'title' => $titre,
            'bon' => $bon,
            'fournisseurs' => Fournisseur::where('actif', true)->orderBy('raison_sociale')->get(['id', 'raison_sociale']),
            'emplacements' => Emplacement::where('actif', true)->orderBy('nom')->get(['id', 'nom']),
            'lignes' => $lignes = old('lignes', $lignes),
            'noms' => Article::whereIn('id', array_filter(array_column($lignes, 'article_id')))->get(['id', 'nom', 'reference'])->mapWithKeys(fn ($a) => [$a->id => $a->nom . ' (' . $a->reference . ')'])->all(),
        ];
    }
}
