<?php

namespace App\Http\Controllers\Admin\Crm;

use App\Http\Controllers\Controller;
use App\Http\Requests\Crm\EtapeRequest;
use App\Http\Requests\Crm\OpportuniteRequest;
use App\Models\Crm\Opportunite;
use App\Services\Crm\CrmStatsService;
use App\Services\Crm\OpportuniteService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OpportuniteController extends Controller
{
    /** Nombre maximal de cartes affichées par colonne du Kanban. */
    private const CARTES_PAR_COLONNE = 30;

    public function index(Request $request, CrmStatsService $stats)
    {
        $vue = $request->query('vue') === 'liste' ? 'liste' : 'kanban';
        $donnees = ['title' => 'Opportunités', 'vue' => $vue, 'totaux' => $stats->parEtape()];

        if ($vue === 'kanban') {
            $donnees['colonnes'] = collect(Opportunite::ETAPES)->map(
                fn ($libelle, $etape) => Opportunite::where('etape', $etape)->with('client:id,nom,entreprise')
                    ->latest('updated_at')->limit(self::CARTES_PAR_COLONNE)->get()
            );
        } else {
            $etape = in_array($request->query('etape'), array_keys(Opportunite::ETAPES), true) ? $request->query('etape') : null;
            $donnees['etape'] = $etape;
            $donnees['opportunites'] = Opportunite::with('client:id,nom,entreprise')
                ->when($etape, fn ($q) => $q->where('etape', $etape))
                ->latest('updated_at')->paginate(config('crm.pagination'))->withQueryString();
        }

        return view('admin.pages.crm.opportunites.index', $donnees);
    }

    public function store(OpportuniteRequest $request, OpportuniteService $service): JsonResponse
    {
        $service->enregistrer(null, $request->validated());

        return response()->json(['message' => 'Opportunité créée.'], 201);
    }

    public function update(OpportuniteRequest $request, Opportunite $opportunite, OpportuniteService $service): JsonResponse
    {
        $service->enregistrer($opportunite, $request->validated());

        return response()->json(['message' => 'Opportunité mise à jour.']);
    }

    /** Changement d'étape (Kanban) ; renvoie les totaux recalculés des colonnes. */
    public function etape(EtapeRequest $request, Opportunite $opportunite, OpportuniteService $service, CrmStatsService $stats): JsonResponse
    {
        $service->changerEtape($opportunite, $request->validated()['etape']);

        return response()->json([
            'message' => 'Étape mise à jour.',
            'probabilite' => $opportunite->probabilite,
            'totaux' => $stats->parEtape(),
        ]);
    }

    public function destroy(Opportunite $opportunite, OpportuniteService $service): JsonResponse
    {
        $service->supprimer($opportunite);

        return response()->json(['message' => 'Opportunité supprimée.']);
    }
}
