<?php

namespace App\Http\Controllers\Admin\Compta;

use App\Exceptions\Compta\ComptaException;
use App\Http\Controllers\Controller;
use App\Models\Compta\Compte;
use App\Models\Compta\Exercice;
use App\Models\Compta\Journal;
use App\Services\Compta\FecExporter;
use App\Services\Compta\ReportExporter;
use App\Services\Compta\ReportService;
use Illuminate\Http\Request;

class RapportController extends Controller
{
    private const FILTRES = ['exercice_id' => ['nullable', 'integer'], 'du' => ['nullable', 'date_format:Y-m-d'], 'au' => ['nullable', 'date_format:Y-m-d'],
        'journal_id' => ['nullable', 'integer'], 'compte_id' => ['nullable', 'integer'], 'statut' => ['nullable', 'in:validee,tous'], 'classe' => ['nullable', 'integer', 'between:1,9'], 'page' => ['nullable', 'integer', 'min:1']];

    public function index()
    {
        return view('admin.pages.compta.rapports.index', ['title' => 'États et exports', 'types' => ReportService::TYPES, 'mention' => ReportService::MENTION, 'exercices' => Exercice::orderByDesc('date_debut')->get(['id', 'libelle'])]);
    }

    public function show(Request $request, string $type, ReportService $rapports)
    {
        abort_unless(isset(ReportService::TYPES[$type]), 404);
        $filtres = $request->validate(self::FILTRES);
        try {
            $tableau = $rapports->generer($type, $filtres, true);
        } catch (ComptaException $e) {
            return redirect()->route('admin.compta.rapports.index')->with('error', $e->getMessage());
        }
        $compte = ! empty($filtres['compte_id']) ? Compte::find($filtres['compte_id']) : null;

        return view('admin.pages.compta.rapports.show', [
            'title' => ReportService::TYPES[$type], 'type' => $type, 't' => $tableau, 'filtres' => $filtres, 'compte' => $compte,
            'exercices' => Exercice::orderByDesc('date_debut')->get(['id', 'libelle']),
            'journaux' => Journal::orderBy('code')->get(['id', 'code', 'libelle']),
            'comptesTresorerie' => $type === 'tresorerie' ? Compte::imputables()->where('classe', 5)->orderBy('code')->get(['id', 'code', 'libelle']) : collect(),
        ]);
    }

    public function export(Request $request, string $type, string $format, ReportService $rapports, ReportExporter $exporter)
    {
        abort_unless(isset(ReportService::TYPES[$type]), 404);
        $tableau = $rapports->generer($type, $request->validate(self::FILTRES), false);
        $nom = ReportExporter::nomFichier($type, $format);

        return $format === 'pdf' ? $exporter->pdf($tableau, $nom) : $exporter->csv($tableau, $nom);
    }

    public function fec(Request $request, FecExporter $fec)
    {
        $f = $request->validate(['exercice_id' => ['nullable', 'integer'], 'du' => ['nullable', 'date_format:Y-m-d'], 'au' => ['nullable', 'date_format:Y-m-d']]);

        return $fec->telecharger($f['exercice_id'] ?? null, $f['du'] ?? null, $f['au'] ?? null, ReportExporter::nomFichier('fec', 'csv'));
    }
}
