<?php

namespace App\Http\Controllers\Admin\Crm;

use App\Http\Controllers\Controller;
use App\Http\Requests\Crm\RelanceRequest;
use App\Models\Crm\Relance;
use App\Services\Crm\RelanceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RelanceController extends Controller
{
    private const FILTRES = [
        'a_traiter' => 'À traiter (retard + aujourd’hui)',
        'retard' => 'En retard',
        'aujourdhui' => 'Aujourd’hui',
        'a_venir' => 'À venir',
        'faites' => 'Faites',
        'toutes' => 'Toutes',
    ];

    public function index(Request $request)
    {
        $filtre = in_array($request->query('filtre'), array_keys(self::FILTRES), true) ? $request->query('filtre') : 'a_traiter';
        $maintenant = now();

        $requete = Relance::with(['client:id,nom,entreprise,telephone,whatsapp,email', 'opportunite:id,titre']);
        match ($filtre) {
            'a_traiter' => $requete->where('statut', 'a_faire')->where('echeance', '<=', $maintenant->copy()->endOfDay()),
            'retard' => $requete->where('statut', 'a_faire')->where('echeance', '<', $maintenant),
            'aujourdhui' => $requete->where('statut', 'a_faire')->whereBetween('echeance', [$maintenant->copy()->startOfDay(), $maintenant->copy()->endOfDay()]),
            'a_venir' => $requete->where('statut', 'a_faire')->where('echeance', '>', $maintenant->copy()->endOfDay()),
            'faites' => $requete->where('statut', 'fait'),
            default => $requete,
        };

        return view('admin.pages.crm.relances.index', [
            'title' => 'Relances',
            'filtre' => $filtre,
            'filtres' => self::FILTRES,
            'relances' => $requete->orderBy('echeance', $filtre === 'faites' ? 'desc' : 'asc')
                ->paginate(config('crm.pagination'))->withQueryString(),
            'enRetard' => Relance::where('statut', 'a_faire')->where('echeance', '<', $maintenant)->count(),
        ]);
    }

    public function store(RelanceRequest $request): JsonResponse
    {
        Relance::create($request->validated() + ['statut' => 'a_faire']);

        return response()->json(['message' => 'Relance planifiée.'], 201);
    }

    public function fait(Request $request, Relance $relance, RelanceService $service): JsonResponse
    {
        $fait = $service->marquerFaite($relance, $request->user()->id);

        return response()->json([
            'message' => $fait ? 'Relance marquée comme faite et interaction enregistrée.' : 'Cette relance est déjà traitée.',
        ]);
    }

    public function annuler(Relance $relance): JsonResponse
    {
        Relance::where('id', $relance->id)->where('statut', 'a_faire')->update(['statut' => 'annule']);

        return response()->json(['message' => 'Relance annulée.']);
    }

    public function destroy(Relance $relance): JsonResponse
    {
        $relance->delete();

        return response()->json(['message' => 'Relance supprimée.']);
    }
}
