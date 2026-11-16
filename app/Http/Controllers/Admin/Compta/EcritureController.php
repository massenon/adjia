<?php

namespace App\Http\Controllers\Admin\Compta;

use App\Exceptions\Compta\ComptaException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Compta\EcritureRequest;
use App\Models\Compta\AuditEntry;
use App\Models\Compta\Compte;
use App\Models\Compta\Ecriture;
use App\Models\Compta\Exercice;
use App\Models\Compta\Journal;
use App\Models\Compta\Ligne;
use App\Models\Compta\Periode;
use App\Services\Compta\JournalEntryService;
use Illuminate\Http\Request;

class EcritureController extends Controller
{
    public function index(Request $request)
    {
        $f = $request->validate([
            'journal_id' => ['nullable', 'integer'], 'exercice_id' => ['nullable', 'integer'], 'periode_id' => ['nullable', 'integer'],
            'statut' => ['nullable', 'in:brouillon,validee'], 'compte' => ['nullable', 'string', 'max:12'], 'q' => ['nullable', 'string', 'max:100'],
            'du' => ['nullable', 'date'], 'au' => ['nullable', 'date'],
        ]);

        $filtrer = fn ($requete) => $requete
            ->when($f['journal_id'] ?? null, fn ($q, $v) => $q->where('journal_id', $v))
            ->when($f['exercice_id'] ?? null, fn ($q, $v) => $q->where('exercice_id', $v))
            ->when($f['periode_id'] ?? null, fn ($q, $v) => $q->where('periode_id', $v))
            ->when($f['statut'] ?? null, fn ($q, $v) => $q->where('statut', $v))
            ->when($f['du'] ?? null, fn ($q, $v) => $q->whereDate('date_ecriture', '>=', $v))
            ->when($f['au'] ?? null, fn ($q, $v) => $q->whereDate('date_ecriture', '<=', $v))
            ->when($f['compte'] ?? null, fn ($q, $v) => $q->whereIn('id', Ligne::query()->join('compta_comptes AS c', 'c.id', '=', 'compta_lignes.compte_id')->where('c.code', 'like', addcslashes($v, '\%_') . '%')->select('ecriture_id')))
            ->when($f['q'] ?? null, function ($q, $v) {
                $like = '%' . addcslashes($v, '\%_') . '%';
                $q->where(fn ($w) => $w->where('libelle', 'like', $like)->orWhere('numero', 'like', $like)->orWhere('piece', 'like', $like));
            });

        $totaux = $filtrer(Ecriture::query())->selectRaw('COUNT(*) AS n, COALESCE(SUM(total_debit), 0) AS montant, COALESCE(SUM(statut = ?), 0) AS brouillons', [Ecriture::BROUILLON])->first();
        $ecritures = $filtrer(Ecriture::query()->with('journal:id,code')->withExists('extourne as extournee'))->orderByDesc('date_ecriture')->orderByDesc('id')->paginate(30)->withQueryString();

        return view('admin.pages.compta.ecritures.index', [
            'title' => 'Écritures comptables',
            'ecritures' => $ecritures,
            'filtres' => $f, 'totaux' => $totaux,
            'journaux' => Journal::orderBy('code')->get(['id', 'code', 'libelle']),
            'exercices' => Exercice::orderByDesc('date_debut')->get(['id', 'libelle']),
            'periodes' => ! empty($f['exercice_id']) ? Periode::where('exercice_id', $f['exercice_id'])->orderBy('date_debut')->get(['id', 'libelle']) : collect(),
        ]);
    }

    public function create(Request $request)
    {
        $this->authorize('create', Ecriture::class);

        return view('admin.pages.compta.ecritures.form', $this->donneesForm(new Ecriture(['date_ecriture' => today()]), $this->lignesVides()));
    }

    public function store(EcritureRequest $request, JournalEntryService $service)
    {
        $this->authorize('create', Ecriture::class);
        try {
            $ecriture = $service->creerBrouillon($request->entete(), $request->lignes(), $request->user()->id);

            return $this->apres($request, $service, $ecriture, 'Écriture enregistrée en brouillon.');
        } catch (ComptaException $e) {
            return back()->withInput()->withErrors(['lignes' => $e->getMessage()]);
        }
    }

    public function show(Ecriture $ecriture)
    {
        $this->authorize('view', $ecriture);
        $ecriture->load(['journal', 'exercice:id,libelle', 'extourneDe:id,numero', 'extourne:id,extourne_de_id,numero', 'lignes.compte:id,code,libelle']);

        return view('admin.pages.compta.ecritures.show', [
            'title' => 'Écriture ' . $ecriture->reference(), 'ecriture' => $ecriture,
            'audit' => AuditEntry::with('utilisateur:id,name')->where('cible_type', 'ecriture')->where('cible_id', $ecriture->id)->orderBy('id')->get(),
        ]);
    }

    public function edit(Ecriture $ecriture)
    {
        $this->authorize('update', $ecriture);
        $lignes = $ecriture->lignes()->get()->map(fn ($l) => [
            'compte' => $l->compte_id ? $l->compte->code . ' - ' . $l->compte->libelle : (string) $l->compte_code_attendu, 'libelle' => $l->libelle,
            'debit' => $l->debit ?: null, 'credit' => $l->credit ?: null, 'tiers_id' => $l->tiers_id, 'tiers_nom' => $l->tiers_nom, 'tiers_type' => $l->tiers_type,
        ])->all();

        return view('admin.pages.compta.ecritures.form', $this->donneesForm($ecriture, $lignes));
    }

    public function update(EcritureRequest $request, Ecriture $ecriture, JournalEntryService $service)
    {
        $this->authorize('update', $ecriture);
        try {
            $ecriture = $service->modifierBrouillon($ecriture, $request->entete(), $request->lignes(), $request->user()->id);

            return $this->apres($request, $service, $ecriture, 'Brouillon mis à jour.');
        } catch (ComptaException $e) {
            return back()->withInput()->withErrors(['lignes' => $e->getMessage()]);
        }
    }

    public function destroy(Request $request, Ecriture $ecriture, JournalEntryService $service)
    {
        $this->authorize('delete', $ecriture);
        $service->supprimerBrouillon($ecriture, $request->user()->id);

        return redirect()->route('admin.compta.ecritures.index')->with('success', 'Brouillon supprimé.');
    }

    public function valider(Request $request, Ecriture $ecriture, JournalEntryService $service)
    {
        $this->authorize('validate', $ecriture);
        try {
            $ecriture = $service->valider($ecriture, $request->user()->id);
        } catch (ComptaException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.compta.ecritures.show', $ecriture)->with('success', 'Écriture validée : ' . $ecriture->numero . '.');
    }

    public function validerEnMasse(Request $request, JournalEntryService $service)
    {
        $ids = $request->validate(['ids' => ['required', 'array', 'min:1', 'max:200'], 'ids.*' => ['integer']], ['ids.required' => 'Cochez au moins un brouillon à valider.'])['ids'];
        $r = $service->validerEnMasse($ids, $request->user()->id);

        $redirection = back()->with($r['validees'] > 0 ? 'success' : 'error', $r['validees'] . ' écriture(s) validée(s).');
        if ($r['echecs']) {
            $redirection->with('warning', count($r['echecs']) . ' brouillon(s) n’ont pas pu être validés : ' . implode(' ', array_slice($r['echecs'], 0, 3)));
        }

        return $redirection;
    }

    public function extourner(Request $request, Ecriture $ecriture, JournalEntryService $service)
    {
        $this->authorize('reverse', $ecriture);
        $d = $request->validate(['date' => ['nullable', 'date'], 'motif' => ['nullable', 'string', 'max:120']]);
        try {
            $extourne = $service->extourner($ecriture, isset($d['date']) ? \Carbon\Carbon::parse($d['date']) : null, $request->user()->id, $d['motif'] ?? null);
        } catch (ComptaException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.compta.ecritures.show', $extourne)->with('success', 'Écriture extournée : ' . $extourne->numero . '.');
    }

    private function apres(EcritureRequest $request, JournalEntryService $service, Ecriture $ecriture, string $messageBrouillon)
    {
        if ($request->valider() && $request->user()->can('compta-valider')) {
            try {
                $ecriture = $service->valider($ecriture, $request->user()->id);
            } catch (ComptaException $e) {
                return redirect()->route('admin.compta.ecritures.edit', $ecriture)->with('error', $e->getMessage())->with('info', 'L’écriture est conservée en brouillon.');
            }

            return redirect()->route('admin.compta.ecritures.show', $ecriture)->with('success', 'Écriture validée : ' . $ecriture->numero . '.');
        }

        return redirect()->route('admin.compta.ecritures.show', $ecriture)->with('success', $messageBrouillon);
    }

    private function lignesVides(): array
    {
        return [['compte' => '', 'libelle' => '', 'debit' => null, 'credit' => null], ['compte' => '', 'libelle' => '', 'debit' => null, 'credit' => null]];
    }

    private function donneesForm(Ecriture $ecriture, array $lignes): array
    {
        return [
            'title' => $ecriture->exists ? 'Modifier le brouillon' : 'Nouvelle écriture',
            'ecriture' => $ecriture,
            'journaux' => Journal::where('actif', true)->orderBy('code')->get(['id', 'code', 'libelle']),
            'lignes' => old('lignes', $lignes),
            'comptesAux' => Compte::whereIn('type', [Compte::CLIENT, Compte::FOURNISSEUR])->pluck('type', 'code'),
        ];
    }
}
