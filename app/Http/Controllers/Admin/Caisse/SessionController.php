<?php

namespace App\Http\Controllers\Admin\Caisse;

use App\Http\Controllers\Controller;
use App\Http\Requests\Caisse\CloturerSessionRequest;
use App\Http\Requests\Caisse\OuvrirSessionRequest;
use App\Models\Caisse\PointVente;
use App\Models\Caisse\Session;
use App\Models\Caisse\Vente;
use App\Services\Caisse\CaisseCsvExporter;
use App\Services\Caisse\CashSessionService;
use App\Services\Facturation\PdfRenderer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Ouverture et clôture (API de l'écran de caisse), liste des sessions et rapport Z (écran, PDF, CSV). */
class SessionController extends Controller
{
    private const PAR_PAGE = 25;

    public function ouvrir(OuvrirSessionRequest $request, CashSessionService $sessions): JsonResponse
    {
        $session = $sessions->ouvrir(PointVente::findOrFail((int) $request->input('point_vente_id')), $request->user(), (int) $request->input('fond_caisse'), $request->input('note'));

        return response()->json(['session' => $this->resume($session)], 201);
    }

    public function cloturer(CloturerSessionRequest $request, Session $session, CashSessionService $sessions): JsonResponse
    {
        $this->authorize('cloturer', $session);
        $cloturee = $sessions->cloturer($session, $request->user(), (int) $request->input('especes_comptees'), $request->input('note'), (int) $request->input('en_attente'));

        return response()->json([
            'session' => $this->resume($cloturee),
            'ecart' => $cloturee->ecart,
            'numero_z' => $cloturee->numero_z,
            'url' => route('admin.caisse.sessions.show', $cloturee),
        ]);
    }

    public function index(Request $request)
    {
        $filtres = $this->filtres($request);

        return view('admin.pages.caisse.sessions.index', [
            'title' => 'Sessions de caisse',
            'filtres' => $filtres,
            'sessions' => $this->requete($filtres)->with(['pointVente:id,nom', 'caissier:id,name'])->withCount('ventes')->withSum('ventes', 'total_ttc')->paginate(self::PAR_PAGE)->withQueryString(),
            'pointsVente' => PointVente::orderBy('nom')->get(['id', 'nom']),
        ]);
    }

    public function show(Session $session)
    {
        $this->authorize('view', $session);
        $session->load(['pointVente', 'caissier:id,name', 'mouvements.auteur:id,name']);

        return view('admin.pages.caisse.sessions.show', [
            'title' => $session->numero_z ? 'Rapport Z ' . $session->numero_z : 'Session en cours',
            'session' => $session,
            'rapport' => $session->rapport ?? app(\App\Services\Caisse\CashReportService::class)->rapport($session),
            'ventes' => Vente::where('session_id', $session->id)->with('document:id,numero,statut,montant_avoirs')->orderBy('vendu_le')->get(),
        ]);
    }

    public function pdf(Session $session, PdfRenderer $pdf)
    {
        $this->authorize('view', $session);
        abort_unless($session->rapport, 404);
        $session->load(['pointVente', 'caissier:id,name', 'mouvements.auteur:id,name']);
        $html = view('caisse.z-pdf', ['session' => $session, 'rapport' => $session->rapport, 'ventes' => Vente::where('session_id', $session->id)->orderBy('vendu_le')->get()])->render();

        return response($pdf->depuisHtml($html, 'Rapport Z ' . $session->numero_z, config('app.name')), 200, [
            'Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline; filename="' . $session->numero_z . '.pdf"',
        ]);
    }

    public function csv(Session $session, CaisseCsvExporter $export)
    {
        $this->authorize('view', $session);

        return $export->ventes(Vente::filtrer(['session_id' => $session->id]), ($session->numero_z ?? 'session-' . $session->id) . '-ventes.csv');
    }

    public function export(Request $request, CaisseCsvExporter $export)
    {
        return $export->sessions($this->requete($this->filtres($request)), 'sessions-caisse-' . now()->format('Y-m-d') . '.csv');
    }

    private function filtres(Request $request): array
    {
        return $request->only(['du', 'au', 'point_vente_id', 'statut']);
    }

    private function requete(array $f)
    {
        return Session::query()
            ->when(! empty($f['du']) && strtotime((string) $f['du']), fn ($q) => $q->whereDate('ouverte_le', '>=', $f['du']))
            ->when(! empty($f['au']) && strtotime((string) $f['au']), fn ($q) => $q->whereDate('ouverte_le', '<=', $f['au']))
            ->when(! empty($f['point_vente_id']), fn ($q) => $q->where('point_vente_id', (int) $f['point_vente_id']))
            ->when(in_array($f['statut'] ?? '', [Session::OUVERTE, Session::CLOTUREE], true), fn ($q) => $q->where('statut', $f['statut']))
            ->orderByDesc('ouverte_le')->orderByDesc('id');
    }

    /** @return array<string, mixed> */
    private function resume(Session $s): array
    {
        return ['id' => $s->id, 'point_vente_id' => $s->point_vente_id, 'caissier_id' => $s->caissier_id, 'statut' => $s->statut, 'ouverte_le' => $s->ouverte_le->toIso8601String(), 'fond_caisse' => $s->fond_caisse];
    }
}
