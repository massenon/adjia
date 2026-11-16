<?php

namespace App\Http\Controllers\Admin\Caisse;

use App\Http\Controllers\Controller;
use App\Http\Requests\Caisse\MouvementRequest;
use App\Models\Caisse\Mouvement;
use App\Models\Caisse\PointVente;
use App\Models\Caisse\Session;
use App\Services\Caisse\CashSessionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Mouvements de caisse hors vente (dépôt, retrait, dépense) et remboursements de retours. */
class MouvementController extends Controller
{
    private const PAR_PAGE = 30;

    public function index(Request $request)
    {
        $f = $request->only(['du', 'au', 'point_vente_id', 'type']);
        $requete = Mouvement::query()->with(['session:id,point_vente_id,numero_z', 'session.pointVente:id,nom', 'auteur:id,name'])
            ->when(! empty($f['du']) && strtotime((string) $f['du']), fn ($q) => $q->whereDate('created_at', '>=', $f['du']))
            ->when(! empty($f['au']) && strtotime((string) $f['au']), fn ($q) => $q->whereDate('created_at', '<=', $f['au']))
            ->when(! empty($f['point_vente_id']), fn ($q) => $q->whereIn('session_id', Session::where('point_vente_id', (int) $f['point_vente_id'])->select('id')))
            ->when(isset(Mouvement::TYPES[$f['type'] ?? '']), fn ($q) => $q->where('type', $f['type']))
            ->orderByDesc('created_at')->orderByDesc('id');

        return view('admin.pages.caisse.mouvements.index', [
            'title' => 'Mouvements de caisse',
            'filtres' => $f,
            'mouvements' => $requete->paginate(self::PAR_PAGE)->withQueryString(),
            'pointsVente' => PointVente::orderBy('nom')->get(['id', 'nom']),
        ]);
    }

    public function store(MouvementRequest $request, Session $session, CashSessionService $sessions): JsonResponse
    {
        $this->authorize('operer', $session);
        $m = $sessions->mouvement($session, $request->user(), (string) $request->input('type'), (int) $request->input('montant'), (string) $request->input('motif'), $request->input('justificatif'), $request->file('fichier'));

        return response()->json(['mouvement' => ['id' => $m->id, 'type' => $m->type, 'montant' => $m->montant]], 201);
    }
}
