<?php

namespace App\Services\Crm;

use App\Models\Crm\Client;
use App\Models\Crm\Opportunite;
use App\Models\Crm\Relance;
use Illuminate\Support\Facades\DB;

class CrmStatsService
{
    /** Indicateurs du tableau de bord sur les $jours derniers jours. */
    public function tableauDeBord(int $jours): array
    {
        $depuis = now()->subDays($jours - 1)->startOfDay();

        $pipeline = Opportunite::whereIn('etape', Opportunite::ETAPES_OUVERTES)
            ->selectRaw('COUNT(*) AS nombre, COALESCE(SUM(montant), 0) AS total, COALESCE(SUM(montant * probabilite / 100), 0) AS pondere')
            ->first();

        $gagnees = Opportunite::where('etape', 'gagne')->where('cloture_le', '>=', $depuis)->count();
        $perdues = Opportunite::where('etape', 'perdu')->where('cloture_le', '>=', $depuis)->count();

        return [
            'jours' => $jours,
            'nouveaux_clients' => Client::where('created_at', '>=', $depuis)->count(),
            'clients_total' => Client::count(),
            'pipeline_nombre' => (int) $pipeline->nombre,
            'pipeline_total' => (int) $pipeline->total,
            'pipeline_pondere' => (int) round($pipeline->pondere),
            'gagnees' => $gagnees,
            'perdues' => $perdues,
            'taux_conversion' => $gagnees + $perdues > 0 ? round($gagnees * 100 / ($gagnees + $perdues), 1) : null,
            'relances_en_retard' => Relance::where('statut', 'a_faire')->where('echeance', '<', now())->count(),
            'relances_aujourdhui' => Relance::where('statut', 'a_faire')->whereBetween('echeance', [now(), now()->endOfDay()])->count(),
            'sources' => $this->compter(Client::class, 'source', Client::SOURCES),
            'statuts' => $this->compter(Client::class, 'statut', Client::STATUTS),
            'pipeline_par_etape' => $this->parEtape(),
            'evolution' => $this->evolutionMensuelle(),
        ];
    }

    /** Totaux par étape (nombre et montant FCFA), pour le pipeline et le Kanban. */
    public function parEtape(): array
    {
        $lignes = Opportunite::select('etape', DB::raw('COUNT(*) AS nombre'), DB::raw('COALESCE(SUM(montant), 0) AS total'))
            ->groupBy('etape')->get()->keyBy('etape');

        $resultat = [];
        foreach (Opportunite::ETAPES as $cle => $libelle) {
            $resultat[$cle] = [
                'libelle' => $libelle,
                'nombre' => (int) ($lignes[$cle]->nombre ?? 0),
                'total' => (int) ($lignes[$cle]->total ?? 0),
            ];
        }

        return $resultat;
    }

    private function compter(string $modele, string $colonne, array $libelles): array
    {
        $comptes = $modele::select($colonne, DB::raw('COUNT(*) AS nombre'))->groupBy($colonne)->pluck('nombre', $colonne);

        return collect($libelles)->map(fn ($libelle, $cle) => ['libelle' => $libelle, 'nombre' => (int) ($comptes[$cle] ?? 0)])->all();
    }

    /** Nouveaux clients par mois sur 6 mois glissants. */
    private function evolutionMensuelle(): array
    {
        $depuis = now()->startOfMonth()->subMonths(5);
        $comptes = Client::where('created_at', '>=', $depuis)
            ->select(DB::raw("DATE_FORMAT(created_at, '%Y-%m') AS mois"), DB::raw('COUNT(*) AS nombre'))
            ->groupBy('mois')->pluck('nombre', 'mois');

        $serie = [];
        for ($mois = $depuis->copy(); $mois->lte(now()); $mois->addMonth()) {
            $serie[$mois->copy()->locale('fr')->translatedFormat('M Y')] = (int) ($comptes[$mois->format('Y-m')] ?? 0);
        }

        return $serie;
    }
}
