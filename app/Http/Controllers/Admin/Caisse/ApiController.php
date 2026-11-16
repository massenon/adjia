<?php

namespace App\Http\Controllers\Admin\Caisse;

use App\Http\Controllers\Controller;
use App\Http\Requests\Caisse\PinRequest;
use App\Http\Requests\Caisse\SyncRequest;
use App\Models\Caisse\PointVente;
use App\Models\Caisse\Session;
use App\Models\Crm\Client;
use App\Services\Caisse\CashReportService;
use App\Services\Caisse\PinService;
use App\Services\Caisse\PosCatalogFeed;
use App\Services\Caisse\SyncService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;

/** API JSON de l'écran de caisse : état, jeton CSRF, catalogue et paramètres versionnés (ETag), clients, synchronisation, PIN. */
class ApiController extends Controller
{
    public function etat(Request $request, CashReportService $rapports): JsonResponse
    {
        $sessions = Session::where('statut', Session::OUVERTE)->with('caissier:id,name')->get()->keyBy('point_vente_id');

        return response()->json([
            'utilisateur' => ['id' => $request->user()->id, 'nom' => $request->user()->name],
            'points_vente' => PointVente::where('actif', true)->orderBy('id')->get()->map(fn (PointVente $pv) => [
                'id' => $pv->id, 'code' => $pv->code, 'nom' => $pv->nom, 'format_ticket' => $pv->format_ticket,
                'session' => ($s = $sessions->get($pv->id)) ? [
                    'id' => $s->id, 'caissier_id' => $s->caissier_id, 'caissier' => $s->caissier?->name, 'ouverte_le' => $s->ouverte_le->toIso8601String(), 'fond_caisse' => $s->fond_caisse,
                    // Résumé de la session du caissier (pour l'écran de clôture) : les espèces attendues ne sont jamais envoyées.
                    'rapport' => $s->caissier_id === $request->user()->id ? Arr::except($rapports->rapport($s), ['especes_theoriques']) : null,
                ] : null,
            ])->all(),
            'jeton' => csrf_token(),
        ])->header('Cache-Control', 'no-store');
    }

    /** Jeton CSRF frais : permet à l'écran de reprendre après une longue période hors ligne sans recharger la page. */
    public function jeton(): JsonResponse
    {
        return response()->json(['jeton' => csrf_token()])->header('Cache-Control', 'no-store');
    }

    public function catalogue(Request $request, PosCatalogFeed $feed): JsonResponse|Response
    {
        $pv = (int) $request->input('pv') ? PointVente::find((int) $request->input('pv')) : null;
        $etag = $feed->etag($pv);
        if ($this->identique($request, $etag)) {
            return response('', 304)->header('ETag', $etag);
        }
        $depuis = $request->filled('updated_since') ? $this->date($request->input('updated_since')) : null;

        return response()->json($feed->catalogue($pv, $depuis))->header('ETag', $etag)->header('Cache-Control', 'private, no-cache');
    }

    public function parametres(Request $request, PosCatalogFeed $feed): JsonResponse|Response
    {
        $pv = (int) $request->input('pv') ? PointVente::find((int) $request->input('pv')) : null;
        $donnees = $feed->parametres($pv);
        $etag = '"' . md5(json_encode($donnees)) . '"';
        if ($this->identique($request, $etag)) {
            return response('', 304)->header('ETag', $etag);
        }

        return response()->json($donnees)->header('ETag', $etag)->header('Cache-Control', 'private, no-cache');
    }

    /** Recherche en ligne (nom ou téléphone) ou, sans terme, clients récents : nom et téléphone uniquement. */
    public function clients(Request $request, PosCatalogFeed $feed): JsonResponse
    {
        $q = trim((string) $request->input('q', ''));
        if ($q === '') {
            return response()->json(['clients' => $feed->clientsRecents()]);
        }
        $like = '%' . addcslashes($q, '\\%_') . '%';
        $clients = Client::where(fn ($w) => $w->where('nom', 'like', $like)->orWhere('telephone', 'like', $like)->orWhere('whatsapp', 'like', $like))
            ->orderBy('nom')->limit(20)->get(['id', 'nom', 'telephone', 'whatsapp'])
            ->map(fn (Client $c) => ['id' => $c->id, 'nom' => $c->nom, 'telephone' => $c->whatsapp ?: $c->telephone]);

        return response()->json(['clients' => $clients]);
    }

    public function sync(SyncRequest $request, SyncService $sync): JsonResponse
    {
        return response()->json($sync->synchroniser($request->validated()['ventes'], $request->user()))->header('Cache-Control', 'no-store');
    }

    public function verifierPin(PinRequest $request, PinService $pins): JsonResponse
    {
        $pins->verifier($request->user(), (string) $request->input('pin'));

        return response()->json(['ok' => true]);
    }

    private function identique(Request $request, string $etag): bool
    {
        return in_array($etag, array_map('trim', explode(',', (string) $request->header('If-None-Match'))), true);
    }

    private function date(mixed $valeur): ?Carbon
    {
        try {
            return Carbon::parse((string) $valeur);
        } catch (\Throwable) {
            return null;
        }
    }
}
