<?php

namespace App\Http\Controllers\Admin\Crm;

use App\Http\Controllers\Controller;
use App\Http\Requests\Crm\ClientRequest;
use App\Http\Requests\Crm\ImportClientsRequest;
use App\Http\Requests\Crm\InteractionRequest;
use App\Models\Crm\Client;
use App\Models\Crm\Interaction;
use App\Models\Crm\Opportunite;
use App\Models\Crm\Relance;
use App\Models\User;
use App\Services\Crm\ClientCsvExporter;
use App\Services\Crm\ClientCsvImporter;
use App\Services\Crm\InteractionService;
use App\Support\Crm\Csv;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ClientController extends Controller
{
    private const FILTRES = ['q', 'statut', 'source', 'tri', 'sens'];

    public function index(Request $request)
    {
        $filtres = $this->filtres($request);

        // Les compteurs des onglets tiennent compte de la recherche et de la source, pas du statut.
        $compteurs = Client::filtrer(array_diff_key($filtres, ['statut' => 1]))
            ->reorder()->selectRaw('statut, COUNT(*) AS total')->groupBy('statut')->pluck('total', 'statut');

        return view('admin.pages.crm.clients.index', [
            'title' => 'Clients',
            'clients' => Client::filtrer($filtres)->with('responsable:id,name')
                ->paginate(config('crm.pagination'))->withQueryString(),
            'filtres' => $filtres,
            'compteurs' => $compteurs,
            'total' => $compteurs->sum(),
            'responsables' => User::where('is_admin', 1)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    /** Filtres de liste : seules les chaînes sont acceptées (les tableaux injectés dans l'URL sont ignorés). */
    private function filtres(Request $request): array
    {
        return array_filter($request->only(self::FILTRES), 'is_string');
    }

    /** Recherche pour les listes déroulantes (select2) des autres écrans. */
    public function recherche(Request $request): JsonResponse
    {
        $q = addcslashes(trim((string) $request->query('q')), '\\%_');
        $resultats = Client::where(fn ($w) => $w->where('nom', 'like', "%$q%")->orWhere('entreprise', 'like', "%$q%"))
            ->orderBy('nom')->limit(20)->get(['id', 'nom', 'entreprise']);

        return response()->json(['results' => $resultats->map(fn ($c) => [
            'id' => $c->id,
            'text' => $c->nom . ($c->entreprise ? ' (' . $c->entreprise . ')' : ''),
        ])]);
    }

    /** Fiche client pour la modale : champs du formulaire + panneaux d'historique déjà rendus. */
    public function show(Client $client): JsonResponse
    {
        $client->load([
            'interactions' => fn ($q) => $q->latest('date_interaction')->limit(50),
            'interactions.auteur:id,name',
            'opportunites' => fn ($q) => $q->latest()->limit(50),
            'relances' => fn ($q) => $q->orderBy('echeance')->limit(50),
        ]);

        return response()->json([
            'client' => $client->only(['id', 'nom', 'entreprise', 'telephone', 'whatsapp', 'email', 'adresse', 'ville',
                'source', 'statut', 'notes', 'responsable_id', 'consentement_newsletter']) + [
                'etiquettes' => implode(', ', $client->etiquettes ?? []),
                'whatsapp_url' => $client->lienWhatsapp(),
                'tel_url' => $client->lienTelephone(),
            ],
            'html' => view('admin.pages.crm.clients._historique', compact('client'))->render(),
        ]);
    }

    public function store(ClientRequest $request): JsonResponse
    {
        $client = Client::create($request->validated());

        return response()->json(['message' => 'Client créé avec succès.', 'id' => $client->id], 201);
    }

    public function update(ClientRequest $request, Client $client): JsonResponse
    {
        $client->update($request->validated());

        return response()->json(['message' => 'Client mis à jour.', 'id' => $client->id]);
    }

    public function destroy(Client $client): JsonResponse
    {
        $client->delete();

        return response()->json(['message' => 'Client supprimé.']);
    }

    public function storeInteraction(InteractionRequest $request, Client $client, InteractionService $interactions): JsonResponse
    {
        $interactions->enregistrer($client, $request->validated(), $request->user()->id);

        return response()->json(['message' => 'Interaction enregistrée.'], 201);
    }

    public function export(Request $request, ClientCsvExporter $exporter)
    {
        return $exporter->telecharger(
            Client::filtrer($this->filtres($request)),
            'clients-crm-' . now()->format('Ymd-His') . '.csv'
        );
    }

    public function modeleImport()
    {
        return response()->streamDownload(function () {
            $sortie = fopen('php://output', 'w');
            fwrite($sortie, "\xEF\xBB\xBF");
            fputcsv($sortie, array_values(Csv::COLONNES_IMPORT), Csv::SEPARATEUR);
            fputcsv($sortie, [
                'Awa Exemple', 'Société Exemple', '+22901000000', '+22901000000', 'awa@exemple.test', 'Rue 12',
                'Cotonou', 'Site web', 'Prospect', 'vip, devis', 'Ligne d’exemple à supprimer', 'Oui',
            ], Csv::SEPARATEUR);
            fclose($sortie);
        }, 'modele-import-clients.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function import(ImportClientsRequest $request, ClientCsvImporter $importer): JsonResponse
    {
        $rapport = $importer->importer($request->file('fichier'), $request->user()->id, $request->boolean('tout_annuler'));

        return response()->json([
            'message' => $rapport['annule']
                ? 'Import annulé : corrigez les lignes en erreur.'
                : $rapport['crees'] . ' client(s) importé(s).',
            'crees' => $rapport['crees'],
            'html' => view('admin.pages.crm.clients._rapport_import', compact('rapport'))->render(),
        ]);
    }
}
