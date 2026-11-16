<?php

namespace App\Services\Compta;

use App\Models\Compta\Ecriture;
use App\Models\Compta\Exercice;
use Illuminate\Support\Facades\DB;

/** Indicateurs du tableau de bord Comptabilité : uniquement des agrégats des écritures validées, rien n'est estimé. */
class ComptaStats
{
    public function __construct(private ReportService $rapports, private ExerciceService $exercices)
    {
    }

    public function tableauDeBord(): array
    {
        $exercice = $this->exercices->ouvert() ?? Exercice::orderByDesc('date_debut')->first();
        if ($exercice === null) {
            return ['exercice' => null, 'brouillons' => $this->brouillons()];
        }
        $p = $this->rapports->perimetre(['exercice_id' => $exercice->id]);
        $solde = fn (string $prefixe) => (int) $this->base($exercice)->where('c.code', 'like', $prefixe . '%')->selectRaw('COALESCE(SUM(l.debit - l.credit), 0) AS s')->value('s');
        $tva = $this->rapports->tva($p)['extra'];
        $resultat = $this->rapports->resultat($p)['resume'][0][1];

        return [
            'exercice' => $exercice,
            'tresorerie' => $this->base($exercice)->where('c.classe', 5)->groupBy('c.code', 'c.libelle')->orderBy('c.code')
                ->selectRaw('c.code, c.libelle, SUM(l.debit) - SUM(l.credit) AS solde')->get()
                ->map(fn ($c) => ['code' => $c->code, 'libelle' => $c->libelle, 'solde' => (int) $c->solde])->all(),
            'creances' => $solde('411'),
            'dettes' => -$solde('401'),
            'tva' => $tva,
            'resultat' => $resultat,
            'brouillons' => $this->brouillons(),
            'mois' => $this->parMois($exercice),
        ];
    }

    private function base(Exercice $exercice)
    {
        return DB::table('compta_lignes AS l')->join('compta_ecritures AS e', 'e.id', '=', 'l.ecriture_id')->join('compta_comptes AS c', 'c.id', '=', 'l.compte_id')
            ->where('e.statut', Ecriture::VALIDEE)->where('e.exercice_id', $exercice->id);
    }

    /** @return array{nombre: int, recents: \Illuminate\Support\Collection} */
    private function brouillons(): array
    {
        return [
            'nombre' => Ecriture::where('statut', Ecriture::BROUILLON)->count(),
            'recents' => Ecriture::with('journal:id,code')->where('statut', Ecriture::BROUILLON)->orderByDesc('id')->limit(5)->get(['id', 'journal_id', 'date_ecriture', 'libelle', 'message']),
        ];
    }

    /** @return array<int, array{label: string, produits: int, charges: int}> produits et charges de chaque mois de l'exercice */
    private function parMois(Exercice $exercice): array
    {
        $sommes = $this->base($exercice)->where('e.nature', '!=', Ecriture::CLOTURE)->whereBetween('c.classe', [6, 8])
            ->groupByRaw("DATE_FORMAT(e.date_ecriture, '%Y-%m')")->orderByRaw("DATE_FORMAT(e.date_ecriture, '%Y-%m')")
            ->selectRaw("DATE_FORMAT(e.date_ecriture, '%Y-%m') AS mois,
                SUM(CASE WHEN c.classe = 7 OR c.code LIKE '82%' OR c.code LIKE '84%' OR c.code LIKE '86%' OR c.code LIKE '88%' THEN l.credit - l.debit ELSE 0 END) AS produits,
                SUM(CASE WHEN c.classe = 6 OR c.code LIKE '81%' OR c.code LIKE '83%' OR c.code LIKE '85%' OR c.code LIKE '87%' OR c.code LIKE '89%' THEN l.debit - l.credit ELSE 0 END) AS charges")
            ->get()->keyBy('mois');

        $mois = [];
        for ($d = $exercice->date_debut->copy()->startOfMonth(); $d->lte($exercice->date_fin); $d = $d->copy()->addMonth()) {
            $cle = $d->format('Y-m');
            $mois[] = ['label' => ucfirst($d->locale('fr')->translatedFormat('M Y')), 'produits' => (int) ($sommes[$cle]->produits ?? 0), 'charges' => (int) ($sommes[$cle]->charges ?? 0)];
        }

        return $mois;
    }
}
