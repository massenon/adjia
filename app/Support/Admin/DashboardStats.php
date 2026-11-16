<?php

namespace App\Support\Admin;

use App\Models\Admin\Order;
use App\Models\ClickEvent;
use App\Models\Crm\Relance;
use App\Models\ProductReview;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Indicateurs du tableau de bord principal de l'administration (période glissante, montants en FCFA).
 */
class DashboardStats
{
    /** Statuts exclus du chiffre d'affaires : annulée, retournée, paiement non effectué, échec de livraison. */
    private const STATUTS_EXCLUS = [ORDER_CANCELLED, ORDER_RETURN, ORDER_NOT_PAYMENT_YET, ORDER_DELIVERED_FAILED];

    public const STATUT_LABELS = [
        ORDER_PENDING => 'En attente',
        ORDER_PROCESSING => 'En préparation',
        ORDER_SHIPPED => 'Expédiée',
        ORDER_DELIVERED => 'Livrée',
        ORDER_CANCELLED => 'Annulée',
        ORDER_RETURN => 'Retournée',
        ORDER_NOT_PAYMENT_YET => 'Paiement en attente',
        ORDER_DELIVERED_FAILED => 'Livraison échouée',
    ];

    public function __construct(private int $days = 30)
    {
    }

    private function since()
    {
        return now()->subDays($this->days - 1)->startOfDay();
    }

    private function orders()
    {
        return Order::where('created_at', '>=', $this->since());
    }

    /** @return array<string, int> */
    public function kpis(): array
    {
        $valid = fn () => $this->orders()->whereNotIn('Order_Status', self::STATUTS_EXCLUS);
        $count = (int) $valid()->count();
        $revenue = (int) round((float) $valid()->sum('Grand_Total'));

        return [
            'commandes' => (int) $this->orders()->count(),
            'chiffre_affaires' => $revenue,
            'panier_moyen' => $count > 0 ? (int) round($revenue / $count) : 0,
            'nouveaux_clients' => (int) User::where('is_admin', 0)->where('created_at', '>=', $this->since())->count(),
            'avis_a_moderer' => (int) ProductReview::where('status', ProductReview::STATUS_PENDING)->count(),
            'relances_en_retard' => (int) Relance::where('statut', 'a_faire')->where('echeance', '<', now())->count(),
            'commandes_en_attente' => (int) Order::where('Order_Status', ORDER_PENDING)->count(),
        ];
    }

    /** Ventes par jour : libellés, chiffre d'affaires et nombre de commandes. */
    public function ventesParJour(): array
    {
        $rows = $this->orders()->whereNotIn('Order_Status', self::STATUTS_EXCLUS)
            ->select(DB::raw('DATE(created_at) as jour'), DB::raw('COUNT(*) as n'), DB::raw('SUM(Grand_Total) as ca'))
            ->groupBy('jour')->get()->keyBy('jour');

        $labels = $ca = $n = [];
        for ($d = $this->since(); $d->lte(now()); $d = $d->copy()->addDay()) {
            $key = $d->format('Y-m-d');
            $labels[] = $d->format('d/m');
            $ca[] = (int) round((float) ($rows[$key]->ca ?? 0));
            $n[] = (int) ($rows[$key]->n ?? 0);
        }

        return ['labels' => $labels, 'ca' => $ca, 'commandes' => $n];
    }

    /** Commandes de la période par statut (libellés français). */
    public function commandesParStatut(): array
    {
        $rows = $this->orders()->select('Order_Status', DB::raw('COUNT(*) as n'))->groupBy('Order_Status')->pluck('n', 'Order_Status');
        $labels = $values = [];
        foreach (self::STATUT_LABELS as $statut => $label) {
            if (($rows[$statut] ?? 0) > 0) {
                $labels[] = $label;
                $values[] = (int) $rows[$statut];
            }
        }

        return ['labels' => $labels, 'values' => $values];
    }

    /** Clics WhatsApp et appels par jour. */
    public function clics(): array
    {
        $rows = ClickEvent::where('created_at', '>=', $this->since())->whereIn('type', ['whatsapp', 'call'])
            ->select(DB::raw('DATE(created_at) as jour'), 'type', DB::raw('COUNT(*) as n'))
            ->groupBy('jour', 'type')->get();
        $map = [];
        foreach ($rows as $r) {
            $map[$r->jour][$r->type] = (int) $r->n;
        }

        $labels = $whatsapp = $call = [];
        for ($d = $this->since(); $d->lte(now()); $d = $d->copy()->addDay()) {
            $key = $d->format('Y-m-d');
            $labels[] = $d->format('d/m');
            $whatsapp[] = $map[$key]['whatsapp'] ?? 0;
            $call[] = $map[$key]['call'] ?? 0;
        }

        return ['labels' => $labels, 'whatsapp' => $whatsapp, 'appel' => $call];
    }

    public function dernieresCommandes(int $limit = 8)
    {
        return Order::with('user:id,name')->latest('id')->limit($limit)->get();
    }
}
