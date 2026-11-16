<?php

namespace App\Http\Controllers\Admin\Stock;

use App\Http\Controllers\Controller;
use App\Http\Requests\Stock\OrdreFabricationRequest;
use App\Models\Admin\Order;
use App\Models\Facturation\Document;
use App\Models\Stock\Emplacement;
use App\Models\Stock\Nomenclature;
use App\Models\Stock\OrdreFabrication;
use App\Services\Stock\BomService;
use App\Services\Stock\ManufacturingService;

class OrdreFabricationController extends Controller
{
    public function index()
    {
        return view('admin.pages.stock.ordres.index', [
            'title' => 'Ordres de fabrication',
            'ordres' => OrdreFabrication::with(['article:id,nom,reference,unite_stock_id', 'article.uniteStock:id,symbole', 'emplacement:id,nom'])->latest('id')->paginate(20),
        ]);
    }

    public function create()
    {
        return view('admin.pages.stock.ordres.form', [
            'title' => 'Nouvel ordre de fabrication',
            'articles' => Nomenclature::with('article:id,nom,reference')->where('actif', true)->get()->pluck('article')->sortBy('nom'),
            'emplacements' => Emplacement::where('actif', true)->orderBy('nom')->get(['id', 'nom', 'par_defaut']),
            'commandes' => Order::latest('id')->limit(30)->get(['id', 'Order_Number', 'created_at']),
            'devis' => Document::where('type', Document::DEVIS)->whereIn('statut', ['envoye', 'accepte'])->latest('id')->limit(30)->get(['id', 'numero', 'client_nom']),
        ]);
    }

    public function store(OrdreFabricationRequest $request, ManufacturingService $service)
    {
        $ordre = $service->creer($request->validated(), $request->user()->id);

        return redirect()->route('admin.stock.ordres.show', $ordre)->with('success', 'Brouillon créé. Validez-le pour consommer les matières.');
    }

    public function show(OrdreFabrication $ordre, ManufacturingService $service, BomService $bom)
    {
        $ordre->load(['article.nomenclature', 'article.uniteStock', 'emplacement', 'lignes.composant.uniteStock', 'commande:id,Order_Number', 'document:id,numero']);

        return view('admin.pages.stock.ordres.show', [
            'title' => 'Ordre de fabrication ' . $ordre->reference(),
            'ordre' => $ordre,
            'besoins' => $ordre->estBrouillon() ? $bom->besoins($ordre->article->nomenclature, (string) $ordre->quantite) : [],
            'manques' => $ordre->estBrouillon() ? $service->manques($ordre) : [],
        ]);
    }

    public function valider(OrdreFabrication $ordre, ManufacturingService $service)
    {
        $this->authorize('update', $ordre);
        $ordre = $service->valider($ordre, auth()->id());

        return redirect()->route('admin.stock.ordres.show', $ordre)->with('success', 'Ordre validé sous le numéro ' . $ordre->numero . ' : les matières sont sorties du stock.');
    }

    public function annuler(OrdreFabrication $ordre, ManufacturingService $service)
    {
        $this->authorize('update', $ordre);
        $service->annuler($ordre);

        return redirect()->route('admin.stock.ordres.index')->with('success', 'Brouillon annulé.');
    }
}
