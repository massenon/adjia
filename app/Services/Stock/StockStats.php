<?php

namespace App\Services\Stock;

use App\Models\Stock\Article;
use App\Models\Stock\BonCommande;
use App\Models\Stock\Mouvement;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Chiffres du tableau de bord Stock : tout vient de la base, rien n'est estimé ni inventé. */
class StockStats
{
    public function __construct(private ValuationService $valorisation, private StockAlertService $alertes)
    {
    }

    public function tableauDeBord(): array
    {
        $compteurs = $this->alertes->compteurs();
        $attendus = BonCommande::whereIn('statut', [BonCommande::ENVOYE, BonCommande::PARTIEL]);

        return [
            'valeur' => $this->valorisation->valeurTotale(),
            'articles_actifs' => Article::where('actif', true)->count(),
            'sous_seuil' => $compteurs['articles'] - $compteurs['ruptures'],
            'ruptures' => $compteurs['ruptures'],
            'bons_en_cours' => (clone $attendus)->count(),
            'bons_en_cours_montant' => (int) (clone $attendus)->sum('total'),
            'bons_en_retard' => $compteurs['bons'],
            'prix_expires' => $compteurs['prix'],
            'recents' => Mouvement::with(['article:id,nom,reference,unite_stock_id', 'article.uniteStock:id,symbole', 'emplacement:id,nom'])->latest('date_mouvement')->latest('id')->limit(12)->get(),
            'graphiques' => ['categories' => $this->valorisation->valeurParCategorie(), 'flux' => $this->flux(30)],
        ];
    }

    /**
     * Valeur des entrées et des sorties par jour (quantité × coût unitaire du mouvement, FCFA), transferts exclus.
     *
     * @return array<int, array{jour: string, entrees: int, sorties: int}>
     */
    private function flux(int $jours): array
    {
        $debut = now()->subDays($jours - 1)->startOfDay();
        $lignes = DB::table('stock_mouvements')->where('date_mouvement', '>=', $debut)->where('type', '!=', Mouvement::TRANSFERT)
            ->groupBy(DB::raw('DATE(date_mouvement)'))
            ->selectRaw('DATE(date_mouvement) AS jour, COALESCE(SUM(CASE WHEN quantite > 0 THEN ROUND(quantite * cout_unitaire) ELSE 0 END), 0) AS entrees, COALESCE(SUM(CASE WHEN quantite < 0 THEN ROUND(-quantite * cout_unitaire) ELSE 0 END), 0) AS sorties')
            ->get()->keyBy('jour');

        $flux = [];
        for ($i = 0; $i < $jours; $i++) {
            $jour = Carbon::parse($debut)->addDays($i)->format('Y-m-d');
            $flux[] = ['jour' => $jour, 'entrees' => (int) ($lignes[$jour]->entrees ?? 0), 'sorties' => (int) ($lignes[$jour]->sorties ?? 0)];
        }

        return $flux;
    }
}
