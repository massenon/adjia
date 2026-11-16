<?php

namespace App\Http\Controllers\Admin\Compta;

use App\Http\Controllers\Controller;
use App\Models\Compta\Compte;
use App\Models\Crm\Client;
use App\Models\Stock\Fournisseur;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Recherches JSON pour les listes de la saisie : comptes imputables du plan, clients (CRM) et fournisseurs. */
class RechercheController extends Controller
{
    public function comptes(Request $request): JsonResponse
    {
        $comptes = Compte::imputables()->recherche((string) $request->query('q'))
            ->when($request->query('classe'), fn ($q, $c) => $q->where('classe', (int) $c))
            ->orderBy('code')->limit(25)->get(['code', 'libelle', 'type']);

        return response()->json(['results' => $comptes->map(fn ($c) => ['code' => $c->code, 'text' => $c->code . ' - ' . $c->libelle, 'type' => $c->type])]);
    }

    public function tiers(Request $request): JsonResponse
    {
        $like = '%' . addcslashes(trim((string) $request->query('q')), '\\%_') . '%';
        if ($request->query('type') === 'fournisseur') {
            $r = Fournisseur::where('raison_sociale', 'like', $like)->orderBy('raison_sociale')->limit(20)->get(['id', 'raison_sociale'])->map(fn ($f) => ['id' => $f->id, 'text' => $f->raison_sociale]);
        } else {
            $r = Client::where(fn ($w) => $w->where('nom', 'like', $like)->orWhere('entreprise', 'like', $like))->orderBy('nom')->limit(20)->get(['id', 'nom', 'entreprise'])
                ->map(fn ($c) => ['id' => $c->id, 'text' => $c->nom . ($c->entreprise ? ' (' . $c->entreprise . ')' : '')]);
        }

        return response()->json(['results' => $r]);
    }
}
