<?php

namespace App\Http\Controllers\Admin\Facturation;

use App\Http\Controllers\Controller;
use App\Http\Requests\Facturation\DocumentRequest;
use App\Models\Facturation\Document;
use App\Models\Facturation\Paiement;
use App\Services\Facturation\Diffusion;
use App\Services\Facturation\DocumentCsvExporter;
use App\Services\Facturation\DocumentPresenter;
use App\Services\Facturation\DocumentService;
use App\Services\Facturation\InvoiceFactory;
use App\Services\Facturation\LienClient;
use App\Services\Facturation\Parametres;
use App\Services\Facturation\PdfRenderer;
use App\Support\Facturation\Decimals;
use App\Support\Facturation\ProForma;
use App\Models\Admin\Order;
use App\Models\Crm\Opportunite;
use App\Models\DevisDemande;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;

class DocumentController extends Controller
{
    private const FILTRES = ['q', 'statut', 'client_id', 'du', 'au', 'tri', 'sens'];

    private const PAR_PAGE = 20;

    private const TITRES = ['devis' => 'Devis', 'factures' => ProForma::LIBELLE_PLURIEL, 'avoirs' => ProForma::LIBELLE_AVOIR_PLURIEL];

    public function index(Request $request, string $segment)
    {
        $type = Document::SEGMENTS[$segment];
        $filtres = $this->filtres($request);

        // Les compteurs des onglets tiennent compte de la recherche et des dates, pas de l'onglet choisi.
        $compteurs = Document::where('type', $type)->filtrer(Arr::except($filtres, ['statut']))->reorder()
            ->selectRaw('statut, COUNT(*) AS total')->groupBy('statut')->pluck('total', 'statut');
        $enRetard = $type === Document::FACTURE
            ? Document::where('type', $type)->filtrer(Arr::except($filtres, ['statut']) + ['statut' => 'en_retard'])->reorder()->count()
            : 0;

        $totaux = Document::where('type', $type)->filtrer($filtres)->reorder()->selectRaw(
            "COALESCE(SUM(CASE WHEN statut <> 'brouillon' THEN total_ttc ELSE 0 END), 0) AS ttc,
             COALESCE(SUM(CASE WHEN statut IN ('emise', 'partiellement_payee') THEN " . Document::SQL_SOLDE . ' ELSE 0 END), 0) AS reste'
        )->first();

        return view('admin.pages.facturation.index', [
            'title' => self::TITRES[$segment],
            'segment' => $segment,
            'type' => $type,
            'filtres' => $filtres,
            'documents' => Document::where('type', $type)->filtrer($filtres)->with('parent:id,numero')->paginate(self::PAR_PAGE)->withQueryString(),
            'compteurs' => $compteurs,
            'total' => $compteurs->sum(),
            'enRetard' => $enRetard,
            'totaux' => ['ttc' => (int) $totaux->ttc, 'reste' => (int) $totaux->reste],
            'statuts' => Document::STATUTS[$type],
        ]);
    }

    public function create(string $segment, Parametres $parametres)
    {
        $this->authorize('create', Document::class);
        $type = Document::SEGMENTS[$segment];
        $document = new Document(['type' => $type, 'tva_active' => $parametres->tvaActive()]);
        $document->conditions = $type === Document::DEVIS ? $parametres->get('conditions_devis') : $parametres->get('conditions_paiement');

        return view('admin.pages.facturation.form', $this->donneesFormulaire($document, $parametres) + [
            'sources' => $this->sources($type),
        ]);
    }

    public function store(DocumentRequest $request, string $segment, DocumentService $documents)
    {
        $this->authorize('create', Document::class);
        $document = $documents->enregistrer(null, Document::SEGMENTS[$segment], $request->entete(), $request->lignes(), $request->user()->id);

        return redirect()->route('admin.facturation.documents.show', $document)->with('success', 'Brouillon enregistré. Vérifiez-le puis émettez-le.');
    }

    public function show(Document $document, DocumentPresenter $presentateur, LienClient $liens, Diffusion $diffusion, InvoiceFactory $factory, Parametres $parametres)
    {
        $this->authorize('view', $document);
        $document->load('client', 'commande:id,Order_Number', 'opportunite:id,titre', 'enfants:id,parent_id,type,numero,statut,total_ttc', 'paiements.auteur:id,name', 'lignes');
        $emis = ! $document->estBrouillon();

        return view('admin.pages.facturation.show', $presentateur->donnees($document) + [
            'title' => $document->libelleType() . ' ' . $document->reference(),
            'journal' => $document->journal()->with('auteur:id,name')->limit(30)->get(),
            'lien' => $emis ? $liens->url($document) : null,
            'lienJours' => (int) $parametres->get('lien_validite_jours'),
            'lienWhatsapp' => $emis ? $document->lienWhatsapp($diffusion->messageWhatsapp($document)) : null,
            'restants' => $document->estFacture() && $emis ? array_map(fn (int $n) => Decimals::texte($n, 3), $factory->quantitesRestantes($document)) : [],
            'modes' => Paiement::MODES,
        ]);
    }

    public function edit(Document $document, Parametres $parametres)
    {
        $this->authorize('update', $document);
        $document->load('lignes');

        return view('admin.pages.facturation.form', $this->donneesFormulaire($document, $parametres) + ['sources' => null]);
    }

    public function update(DocumentRequest $request, Document $document, DocumentService $documents)
    {
        $this->authorize('update', $document);
        $documents->enregistrer($document, $document->type, $request->entete(), $request->lignes(), $request->user()->id);

        return redirect()->route('admin.facturation.documents.show', $document)->with('success', 'Brouillon mis à jour.');
    }

    public function destroy(Document $document, DocumentService $documents)
    {
        $this->authorize('delete', $document);
        $documents->supprimerBrouillon($document);

        return redirect()->route('admin.facturation.documents.index', array_search($document->type, Document::SEGMENTS, true))
            ->with('success', 'Brouillon supprimé.');
    }

    /** PDF affiché dans le navigateur, ou téléchargé avec ?telecharger=1. */
    public function pdf(Request $request, Document $document, PdfRenderer $pdf)
    {
        $this->authorize('view', $document);

        return response($pdf->rendre($document), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => ($request->boolean('telecharger') ? 'attachment' : 'inline') . '; filename="' . $pdf->nomFichier($document) . '"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function export(Request $request, string $segment, DocumentCsvExporter $export)
    {
        $this->authorize('export', Document::class);
        $type = Document::SEGMENTS[$segment];

        return $export->telecharger(Document::where('type', $type)->filtrer($this->filtres($request)), 'facturation-' . $segment . '-' . now()->format('Y-m-d') . '.csv');
    }

    /** Filtres de liste : seules les chaînes sont acceptées (les tableaux injectés dans l'URL sont ignorés). */
    private function filtres(Request $request): array
    {
        return array_filter($request->only(self::FILTRES), 'is_string');
    }

    private function donneesFormulaire(Document $document, Parametres $parametres): array
    {
        return [
            'title' => $document->exists ? 'Modifier le brouillon' : ($document->estDevis() ? 'Nouveau devis' : 'Nouvelle ' . mb_strtolower($document->libelleType())),
            'document' => $document,
            'tauxDefaut' => $parametres->tauxTva(),
            'tvaActive' => $parametres->tvaActive(),
            'lignes' => old('lignes', $document->exists
                ? $document->lignes->map(fn ($l) => [
                    'designation' => $l->designation, 'description' => $l->description, 'quantite' => rtrim(rtrim((string) $l->quantite, '0'), '.') ?: '0',
                    'unite' => $l->unite, 'prix_unitaire' => $l->prix_unitaire, 'remise' => rtrim(rtrim((string) $l->remise, '0'), '.') ?: '0',
                    'tva_taux' => rtrim(rtrim((string) $l->tva_taux, '0'), '.') ?: '0', 'produit_id' => $l->produit_id,
                ])->all()
                : [['designation' => '', 'description' => '', 'quantite' => '1', 'unite' => 'unité', 'prix_unitaire' => '', 'remise' => '0', 'tva_taux' => $parametres->tauxTva(), 'produit_id' => null]]),
        ];
    }

    /** Sources de pré-remplissage proposées sur l'écran de création (aucune requête par ligne). */
    private function sources(string $type): array
    {
        if ($type === Document::DEVIS) {
            return [
                'opportunites' => Opportunite::whereIn('etape', Opportunite::ETAPES_OUVERTES)
                    ->whereNotIn('id', Document::select('opportunite_id')->where('type', Document::DEVIS)->whereNotNull('opportunite_id'))
                    ->with('client:id,nom')->latest('updated_at')->limit(30)->get(['id', 'client_id', 'titre', 'montant']),
                'demandes' => DevisDemande::whereNotIn('id', Document::select('devis_demande_id')->whereNotNull('devis_demande_id'))
                    ->with('client:id,nom')->latest()->limit(30)->get(['id', 'client_id', 'service', 'produit', 'created_at']),
            ];
        }

        return [
            'commandes' => Order::whereNotIn('id', Document::select('order_id')->where('type', Document::FACTURE)->whereNotNull('order_id'))
                ->latest()->limit(30)->get(['id', 'Order_Number', 'Grand_Total', 'created_at']),
        ];
    }
}
