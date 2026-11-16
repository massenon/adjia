<?php

namespace App\Services\Facturation;

use App\Models\Facturation\Document;
use App\Models\Facturation\Paiement;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Indicateurs du tableau de bord Facturation. Uniquement des chiffres lus en base : aucune donnée estimée.
 * Montants en FCFA (entiers).
 */
class FacturationStats
{
    /** @return array<string, mixed> indicateurs sur la période [$debut, $fin] ; impayés et retards sont toujours « à ce jour ». */
    public function tableauDeBord(Carbon $debut, Carbon $fin): array
    {
        $emises = fn () => Document::where('type', Document::FACTURE)->where('statut', '!=', Document::BROUILLON)
            ->whereBetween('date_emission', [$debut->toDateString(), $fin->toDateString()]);
        $avoirs = fn () => Document::where('type', Document::AVOIR)->where('statut', 'emis')
            ->whereBetween('date_emission', [$debut->toDateString(), $fin->toDateString()]);

        $facture = (int) $emises()->sum('total_ttc') - (int) $avoirs()->sum('total_ttc');
        $factureHt = (int) $emises()->sum('total_ht') - (int) $avoirs()->sum('total_ht');
        $encaisse = (int) Paiement::whereBetween('date_paiement', [$debut->toDateString(), $fin->toDateString()])->sum('montant');

        $solde = Document::SQL_SOLDE;
        $ouvertes = fn () => Document::aEncaisser()->whereRaw("$solde > 0");
        $retard = fn () => $ouvertes()->whereDate('date_echeance', '<', today());

        $devisEnCours = Document::where('type', Document::DEVIS)->where('statut', 'envoye')
            ->where(fn ($q) => $q->whereNull('validite_jusqu_au')->orWhereDate('validite_jusqu_au', '>=', today()));
        $decisions = Document::where('type', Document::DEVIS)->whereIn('statut', ['accepte', 'refuse', 'expire'])
            ->whereBetween('date_emission', [$debut->toDateString(), $fin->toDateString()])
            ->selectRaw('statut, COUNT(*) AS n')->groupBy('statut')->pluck('n', 'statut');
        $acceptes = (int) ($decisions['accepte'] ?? 0);
        $decides = (int) $decisions->sum();

        return [
            'facture_ttc' => $facture,
            'facture_ht' => $factureHt,
            'encaisse' => $encaisse,
            'impayes_montant' => (int) $ouvertes()->sum(DB::raw($solde)),
            'impayes_nombre' => $ouvertes()->count(),
            'retard_montant' => (int) $retard()->sum(DB::raw($solde)),
            'retard_nombre' => $retard()->count(),
            'devis_en_cours_nombre' => (clone $devisEnCours)->count(),
            'devis_en_cours_montant' => (int) (clone $devisEnCours)->sum('total_ttc'),
            'devis_acceptes' => $acceptes,
            'devis_decides' => $decides,
            'taux_acceptation' => $decides > 0 ? round($acceptes * 100 / $decides, 1) : null,
            'graphiques' => $this->graphiques($debut, $fin),
        ];
    }

    /** @return array{mois: array, modes: array, statuts: array} */
    private function graphiques(Carbon $debut, Carbon $fin): array
    {
        $depuis = $fin->copy()->startOfMonth()->subMonths(11);
        $mois = [];
        for ($m = $depuis->copy(); $m->lte($fin); $m->addMonth()) {
            $mois[$m->format('Y-m')] = ['label' => $m->translatedFormat('M Y'), 'facture' => 0, 'encaisse' => 0];
        }

        $factures = Document::whereIn('type', [Document::FACTURE, Document::AVOIR])->whereIn('statut', ['emise', 'partiellement_payee', 'payee', 'annulee', 'emis'])
            ->where('date_emission', '>=', $depuis->toDateString())
            ->selectRaw("DATE_FORMAT(date_emission, '%Y-%m') AS m, SUM(CASE WHEN type = 'avoir' THEN -total_ttc ELSE total_ttc END) AS total")
            ->groupBy('m')->pluck('total', 'm');
        foreach ($factures as $cle => $total) {
            if (isset($mois[$cle])) {
                $mois[$cle]['facture'] = (int) $total;
            }
        }
        $encaisses = Paiement::where('date_paiement', '>=', $depuis->toDateString())
            ->selectRaw("DATE_FORMAT(date_paiement, '%Y-%m') AS m, SUM(montant) AS total")->groupBy('m')->pluck('total', 'm');
        foreach ($encaisses as $cle => $total) {
            if (isset($mois[$cle])) {
                $mois[$cle]['encaisse'] = (int) $total;
            }
        }

        $modes = Paiement::whereBetween('date_paiement', [$debut->toDateString(), $fin->toDateString()])
            ->selectRaw('mode, SUM(montant) AS total')->groupBy('mode')->pluck('total', 'mode');
        $statuts = Document::where('type', Document::FACTURE)->where('statut', '!=', Document::BROUILLON)
            ->selectRaw('statut, COUNT(*) AS n')->groupBy('statut')->pluck('n', 'statut');

        return [
            'mois' => array_values($mois),
            'modes' => $modes->mapWithKeys(fn ($total, $mode) => [Paiement::MODES[$mode] ?? $mode => (int) $total])->all(),
            'statuts' => $statuts->mapWithKeys(fn ($n, $statut) => [Document::STATUTS[Document::FACTURE][$statut] ?? $statut => (int) $n])->all(),
        ];
    }
}
