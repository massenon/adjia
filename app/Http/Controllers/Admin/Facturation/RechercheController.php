<?php

namespace App\Http\Controllers\Admin\Facturation;

use App\Http\Controllers\Controller;
use App\Models\Admin\Product;
use App\Models\Crm\Client;
use App\Services\Facturation\InvoiceFactory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Recherches JSON pour les listes déroulantes de l'éditeur (clients du CRM, produits du catalogue). */
class RechercheController extends Controller
{
    public function clients(Request $request): JsonResponse
    {
        $q = '%' . addcslashes(trim((string) $request->query('q')), '\\%_') . '%';
        $clients = Client::where(fn ($w) => $w->where('nom', 'like', $q)->orWhere('entreprise', 'like', $q)->orWhere('telephone', 'like', $q)->orWhere('email', 'like', $q))
            ->orderBy('nom')->limit(20)->get(['id', 'nom', 'entreprise', 'adresse', 'ville', 'email', 'telephone', 'whatsapp']);

        return response()->json(['results' => $clients->map(fn (Client $c) => [
            'id' => $c->id,
            'text' => $c->nom . ($c->entreprise ? ' (' . $c->entreprise . ')' : ''),
            'nom' => $c->nom,
            'entreprise' => $c->entreprise,
            'adresse' => trim($c->adresse . ($c->ville ? ($c->adresse ? ', ' : '') . $c->ville : '')),
            'email' => $c->email,
            'telephone' => $c->whatsapp ?: $c->telephone,
        ])]);
    }

    public function produits(Request $request, InvoiceFactory $factory): JsonResponse
    {
        $q = '%' . addcslashes(trim((string) $request->query('q')), '\\%_') . '%';
        $produits = Product::where('Status', 1)->where(fn ($w) => $w->where('fr_Product_Name', 'like', $q)->orWhere('en_Product_Name', 'like', $q))
            ->orderBy('fr_Product_Name')->limit(20)->get(['id', 'fr_Product_Name', 'en_Product_Name', 'Price', 'Discount_Price', 'price_from']);

        return response()->json(['results' => $produits->map(function (Product $p) use ($factory) {
            $ligne = $factory->ligneProduit($p);

            return ['id' => $p->id, 'text' => $ligne['designation'], 'ligne' => $ligne];
        })]);
    }
}
