<?php

namespace App\Services\Stock;

use App\Mail\StockAlertMail;
use App\Models\Stock\Alerte;
use App\Models\Stock\Article;
use App\Models\Stock\BonCommande;
use App\Models\Stock\FournisseurArticle;
use App\Services\Emails\SafeMailer;
use App\Support\Stock\Qty;
use Illuminate\Support\Facades\Cache;

/**
 * Alertes du module : articles sous leur seuil ou leur point de commande, prix fournisseur dont la validité est dépassée,
 * bons de commande en retard. Le récapitulatif par e-mail part au plus une fois par jour et par alerte tant que son état
 * ne change pas (table stock_alertes) ; relancer la commande le même jour n'envoie rien de plus.
 */
class StockAlertService
{
    private const CACHE = 'stock.compteurs';

    public function __construct(private SafeMailer $mailer, private StockSettings $reglages)
    {
    }

    /**
     * Alertes en cours, indexées par clé (« article:12 ») : état + données d'affichage.
     *
     * @return array<string, array{etat: string, type: string, libelle: string, detail: string, route: string, id: int}>
     */
    public function courantes(): array
    {
        $alertes = [];
        foreach (Article::enAlerte()->avecTotal()->with('uniteStock')->orderBy('stock_articles.nom')->get() as $article) {
            $total = Qty::norm((string) $article->stock_total);
            $etat = $article->etatPour($total);
            $alertes['article:' . $article->id] = [
                'type' => 'article', 'etat' => $etat, 'id' => $article->id, 'route' => 'admin.stock.articles.show',
                'libelle' => $article->nom . ' (' . $article->reference . ')',
                'detail' => Article::ETATS[$etat] . ' : ' . Qty::format($total) . ' ' . $article->uniteStock->symbole . ' en stock, seuil ' . Qty::format($article->seuil_minimum) . ', point de commande ' . Qty::format($article->point_commande),
            ];
        }
        foreach (FournisseurArticle::with(['article:id,nom,reference', 'fournisseur:id,raison_sociale'])->where('actif', true)->whereDate('valide_jusqu_au', '<', today())->get() as $prix) {
            $alertes['prix:' . $prix->id] = [
                'type' => 'prix', 'etat' => 'expire', 'id' => $prix->fournisseur_id, 'route' => 'admin.stock.fournisseurs.show',
                'libelle' => $prix->article->nom . ' chez ' . $prix->fournisseur->raison_sociale,
                'detail' => 'Prix à renégocier : validité dépassée depuis le ' . $prix->valide_jusqu_au->format('d/m/Y'),
            ];
        }
        foreach (BonCommande::with('fournisseur:id,raison_sociale')->whereIn('statut', [BonCommande::ENVOYE, BonCommande::PARTIEL])->whereDate('date_livraison_prevue', '<', today())->get() as $bon) {
            $alertes['bc:' . $bon->id] = [
                'type' => 'bon', 'etat' => 'retard', 'id' => $bon->id, 'route' => 'admin.stock.bons.show',
                'libelle' => $bon->numero . ' (' . $bon->fournisseur->raison_sociale . ')',
                'detail' => 'Livraison prévue le ' . $bon->date_livraison_prevue->format('d/m/Y') . ', toujours attendue',
            ];
        }

        return $alertes;
    }

    /** Compteurs pour les badges du menu et du tableau de bord (mis en cache une minute). */
    public function compteurs(): array
    {
        return Cache::remember(self::CACHE, 60, function () {
            $alertes = collect($this->courantes());

            return [
                'articles' => $alertes->where('type', 'article')->count(),
                'ruptures' => $alertes->where('etat', 'rupture')->count(),
                'prix' => $alertes->where('type', 'prix')->count(),
                'bons' => $alertes->where('type', 'bon')->count(),
                'total' => $alertes->count(),
            ];
        });
    }

    /**
     * Envoie le récapitulatif des alertes « dues » (nouvelles, changées d'état, ou pas encore notifiées aujourd'hui).
     *
     * @return array{dues: int, envoyees: int, raison: ?string}
     */
    public function envoyer(): array
    {
        Cache::forget(self::CACHE);
        $courantes = $this->courantes();
        Alerte::whereNotIn('cle', array_keys($courantes) ?: [''])->delete();

        $connues = Alerte::pluck('etat', 'cle');
        $notifiees = Alerte::whereDate('notifie_le', today())->pluck('cle')->all();
        $dues = array_filter($courantes, fn (array $a, string $cle) => ! isset($connues[$cle]) || $connues[$cle] !== $a['etat'] || ! in_array($cle, $notifiees, true), ARRAY_FILTER_USE_BOTH);
        if ($dues === []) {
            return ['dues' => 0, 'envoyees' => 0, 'raison' => null];
        }

        $destinataire = $this->reglages->destinataireAlertes();
        if ($destinataire === null) {
            return ['dues' => count($dues), 'envoyees' => 0, 'raison' => 'Aucun destinataire valide dans les réglages du stock.'];
        }
        if (! $this->mailer->send($destinataire, new StockAlertMail($dues))) {
            return ['dues' => count($dues), 'envoyees' => 0, 'raison' => 'L’envoi de l’e-mail a échoué.'];
        }
        foreach ($dues as $cle => $alerte) {
            Alerte::updateOrCreate(['cle' => $cle], ['etat' => $alerte['etat'], 'notifie_le' => today()]);
        }

        return ['dues' => count($dues), 'envoyees' => count($dues), 'raison' => null];
    }
}
