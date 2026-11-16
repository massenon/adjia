<?php

namespace App\Services\Caisse;

use App\Models\Caisse\Mouvement;
use App\Models\Caisse\Retour;
use App\Models\Caisse\Session;
use App\Models\Caisse\Vente;
use App\Models\Caisse\VenteLigne;
use App\Models\Caisse\VentePaiement;
use Carbon\Carbon;

/**
 * Calculs de la caisse : rapport d'une session (base du rapport Z, figé à la clôture) et statistiques du tableau de bord.
 * Tout est calculé en SQL sur des entiers FCFA ; rien n'est estimé.
 */
class CashReportService
{
    /**
     * @return array<string, mixed>
     */
    public function rapport(Session $session): array
    {
        $ventes = Vente::where('session_id', $session->id);
        $totaux = (clone $ventes)->selectRaw('COUNT(*) AS n, COALESCE(SUM(total_ttc),0) AS ttc, COALESCE(SUM(total_ht),0) AS ht, COALESCE(SUM(total_tva),0) AS tva, COALESCE(SUM(remise_totale),0) AS remises, COALESCE(SUM(hors_ligne),0) AS hors_ligne')->first();
        $avertissements = (clone $ventes)->whereNotNull('avertissements')->count();

        $parMode = VentePaiement::query()->join('caisse_ventes', 'caisse_ventes.id', '=', 'caisse_paiements.vente_id')
            ->where('caisse_ventes.session_id', $session->id)
            ->selectRaw('caisse_paiements.mode AS mode, SUM(caisse_paiements.montant) AS total, COUNT(*) AS n')
            ->groupBy('caisse_paiements.mode')->pluck('total', 'mode')->map(fn ($v) => (int) $v)->all();

        $retours = Retour::where('session_id', $session->id);
        $retoursMontant = (int) (clone $retours)->sum('montant');
        $retoursEspeces = (int) (clone $retours)->where('mode', 'especes')->sum('montant');
        $mouvements = Mouvement::where('session_id', $session->id)->whereIn('type', Mouvement::MANUELS)
            ->selectRaw('type, SUM(montant) AS total, COUNT(*) AS n')->groupBy('type')->get()->keyBy('type');
        $depots = (int) ($mouvements[Mouvement::DEPOT]->total ?? 0);
        $retraits = (int) ($mouvements[Mouvement::RETRAIT]->total ?? 0);
        $depenses = (int) ($mouvements[Mouvement::DEPENSE]->total ?? 0);

        $especes = (int) ($parMode['especes'] ?? 0);
        $theorique = $session->fond_caisse + $especes + $depots - $retraits - $depenses - $retoursEspeces;

        return [
            'ventes' => (int) $totaux->n,
            'total_ttc' => (int) $totaux->ttc,
            'total_ht' => (int) $totaux->ht,
            'total_tva' => (int) $totaux->tva,
            'remises' => (int) $totaux->remises,
            'panier_moyen' => $totaux->n > 0 ? intdiv((int) $totaux->ttc + intdiv((int) $totaux->n, 2), (int) $totaux->n) : 0,
            'ventes_hors_ligne' => (int) $totaux->hors_ligne,
            'ventes_avec_avertissement' => $avertissements,
            'par_mode' => $parMode,
            'retours_nombre' => (int) (clone $retours)->count(),
            'retours_montant' => $retoursMontant,
            'retours_especes' => $retoursEspeces,
            'depots' => $depots,
            'retraits' => $retraits,
            'depenses' => $depenses,
            'fond_caisse' => $session->fond_caisse,
            'especes_encaissees' => $especes,
            'especes_theoriques' => $theorique,
        ];
    }

    /** @return array<int, array{designation: string, quantite: string, total: int}> */
    public function topProduits(Carbon $du, Carbon $au, ?int $pointVenteId, int $limite = 5): array
    {
        return VenteLigne::query()->join('caisse_ventes', 'caisse_ventes.id', '=', 'caisse_vente_lignes.vente_id')
            ->where('caisse_vente_lignes.type', 'article')
            ->whereBetween('caisse_ventes.vendu_le', [$du, $au])
            ->when($pointVenteId, fn ($q) => $q->where('caisse_ventes.point_vente_id', $pointVenteId))
            ->selectRaw('caisse_vente_lignes.designation AS designation, SUM(caisse_vente_lignes.quantite) AS quantite, SUM(caisse_vente_lignes.total_ht) AS total')
            ->groupBy('caisse_vente_lignes.designation')->orderByDesc('total')->limit($limite)->get()
            ->map(fn ($r) => ['designation' => $r->designation, 'quantite' => rtrim(rtrim((string) $r->quantite, '0'), '.'), 'total' => (int) $r->total])->all();
    }

    /**
     * Indicateurs du tableau de bord sur une période (bornes incluses).
     *
     * @return array<string, mixed>
     */
    public function tableauDeBord(Carbon $du, Carbon $au, ?int $pointVenteId): array
    {
        $ventes = Vente::query()->whereBetween('vendu_le', [$du, $au])->when($pointVenteId, fn ($q) => $q->where('point_vente_id', $pointVenteId));
        $t = (clone $ventes)->selectRaw('COUNT(*) AS n, COALESCE(SUM(total_ttc),0) AS ttc, COALESCE(SUM(hors_ligne),0) AS hl')->first();
        $avertissements = (clone $ventes)->whereNotNull('avertissements')->count();

        $parMode = VentePaiement::query()->join('caisse_ventes', 'caisse_ventes.id', '=', 'caisse_paiements.vente_id')
            ->whereBetween('caisse_ventes.vendu_le', [$du, $au])
            ->when($pointVenteId, fn ($q) => $q->where('caisse_ventes.point_vente_id', $pointVenteId))
            ->selectRaw('caisse_paiements.mode AS mode, SUM(caisse_paiements.montant) AS total')->groupBy('caisse_paiements.mode')
            ->pluck('total', 'mode')->map(fn ($v) => (int) $v)->all();

        $parJour = (clone $ventes)->selectRaw('DATE(vendu_le) AS jour, SUM(total_ttc) AS total, COUNT(*) AS n')->groupBy('jour')->orderBy('jour')->get()
            ->map(fn ($r) => ['jour' => $r->jour, 'total' => (int) $r->total, 'ventes' => (int) $r->n])->all();

        $retours = Retour::query()->whereBetween('created_at', [$du, $au])
            ->when($pointVenteId, fn ($q) => $q->whereIn('vente_id', Vente::where('point_vente_id', $pointVenteId)->select('id')));

        $ecarts = Session::query()->with('pointVente:id,nom')->where('statut', Session::CLOTUREE)->whereNotNull('ecart')->where('ecart', '<>', 0)
            ->whereBetween('cloturee_le', [$du, $au])->when($pointVenteId, fn ($q) => $q->where('point_vente_id', $pointVenteId))
            ->orderByDesc('cloturee_le')->limit(10)->get();

        return [
            'ventes' => (int) $t->n,
            'total_ttc' => (int) $t->ttc,
            'panier_moyen' => $t->n > 0 ? intdiv((int) $t->ttc + intdiv((int) $t->n, 2), (int) $t->n) : 0,
            'ventes_hors_ligne' => (int) $t->hl,
            'ventes_avec_avertissement' => $avertissements,
            'par_mode' => $parMode,
            'par_jour' => $parJour,
            'top_produits' => $this->topProduits($du, $au, $pointVenteId),
            'retours_nombre' => (int) (clone $retours)->count(),
            'retours_montant' => (int) (clone $retours)->sum('montant'),
            'ecarts' => $ecarts,
            'sessions_ouvertes' => Session::where('statut', Session::OUVERTE)->when($pointVenteId, fn ($q) => $q->where('point_vente_id', $pointVenteId))->count(),
        ];
    }
}
