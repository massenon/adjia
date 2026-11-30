<?php

namespace App\Http\Controllers\Admin\Facturation;

use App\Http\Controllers\Controller;
use App\Models\Admin\Order;
use App\Models\Admin\Product;
use App\Models\Crm\Client;
use App\Models\Crm\Opportunite;
use App\Models\DevisDemande;
use App\Models\Facturation\Document;
use App\Services\Facturation\InvoiceFactory;
use Illuminate\Http\Request;

/** Création de brouillons pré-remplis à partir d'une source (demande de devis, opportunité, produit, commande). */
class CreationController extends Controller
{
    public function depuisDemande(Request $request, DevisDemande $demande, InvoiceFactory $factory)
    {
        return $this->vers($factory->devisDepuisDemande($demande, $this->auteur($request)), 'Devis pré-rempli depuis la demande du site.');
    }

    public function depuisOpportunite(Request $request, Opportunite $opportunite, InvoiceFactory $factory)
    {
        return $this->vers($factory->devisDepuisOpportunite($opportunite, $this->auteur($request)), 'Devis pré-rempli depuis l’opportunité.');
    }

    public function depuisProduit(Request $request, Product $product, InvoiceFactory $factory)
    {
        $client = $request->filled('client_id') ? Client::find($request->integer('client_id')) : null;

        return $this->vers($factory->devisDepuisProduit($product, $client, $this->auteur($request)), 'Devis pré-rempli depuis le produit.');
    }

    public function depuisCommande(Request $request, Order $order, InvoiceFactory $factory)
    {
        return $this->vers($factory->factureDepuisCommande($order, $this->auteur($request)), 'Facture pro forma pré-remplie depuis la commande : vérifiez-la puis émettez-la.');
    }

    private function auteur(Request $request): int
    {
        $this->authorize('create', Document::class);

        return $request->user()->id;
    }

    private function vers(Document $document, string $message)
    {
        return redirect()->route('admin.facturation.documents.edit', $document)->with('success', $message);
    }
}
