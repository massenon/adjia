<?php

namespace App\Services\Caisse;

use App\Exceptions\Caisse\CaisseException;
use App\Exceptions\Facturation\FacturationException;
use App\Models\Caisse\Mouvement;
use App\Models\Caisse\Retour;
use App\Models\Caisse\Session;
use App\Models\Caisse\Vente;
use App\Models\Caisse\VenteLigne;
use App\Models\User;
use App\Services\Crm\InteractionService;
use App\Services\Facturation\DocumentService;
use App\Services\Facturation\InvoiceFactory;
use App\Services\Stock\SaleStockAdapter;
use App\Support\Facturation\Decimals;
use App\Support\Facturation\Money;
use Illuminate\Support\Facades\DB;

/**
 * Retour ou annulation d'une vente APRÈS coup : jamais en modifiant la vente ni la session d'origine (qui peut être clôturée),
 * mais par un avoir émis (Facturation), la remise en stock des articles suivis et un mouvement de caisse inverse
 * dans la session actuellement ouverte du point de vente.
 */
class ReturnService
{
    public function __construct(
        private InvoiceFactory $factory,
        private DocumentService $documents,
        private SaleStockAdapter $stock,
        private InteractionService $interactions,
        private Audit $audit,
    ) {
    }

    /**
     * @param array<int|string, mixed>|null $quantites [id de ligne de vente => quantité retournée] ; null = tout ce qui reste
     */
    public function retourner(Vente $vente, ?array $quantites, string $motif, string $mode, User $user): Retour
    {
        $motif = trim($motif);
        if ($motif === '') {
            throw new CaisseException('Le motif du retour est obligatoire.');
        }
        if (! isset(CaisseSettings::MODES[$mode])) {
            throw new CaisseException('Mode de remboursement inconnu.');
        }

        try {
            return DB::transaction(function () use ($vente, $quantites, $motif, $mode, $user) {
                $vente = Vente::whereKey($vente->id)->lockForUpdate()->firstOrFail();
                $session = Session::where('point_vente_id', $vente->point_vente_id)->where('statut', Session::OUVERTE)->lockForUpdate()->first()
                    ?? throw new CaisseException('Ouvrez la caisse du point de vente : le remboursement y sera comptabilisé.');
                $facture = $vente->document()->with('lignes')->firstOrFail();
                $lignes = $vente->lignes()->get();

                $restants = $this->factory->quantitesRestantes($facture);
                $aCrediter = $this->quantitesFacture($lignes, $quantites, $restants);
                $avoir = $this->documents->emettre($this->factory->avoirDepuisFacture($facture, $aCrediter, 'Retour en caisse ' . $vente->reference() . ' : ' . $motif, $user->id), $user->id);

                [$remis, $avertissements] = $this->remettreEnStock($avoir->id, $vente, $lignes, $aCrediter, $user);
                $retour = Retour::create([
                    'vente_id' => $vente->id, 'avoir_id' => $avoir->id, 'session_id' => $session->id, 'motif' => mb_substr($motif, 0, 255),
                    'montant' => $avoir->total_ttc, 'mode' => $mode, 'user_id' => $user->id,
                    'remis_en_stock' => $remis, 'avertissements' => $avertissements ?: null,
                ]);

                Mouvement::create([
                    'session_id' => $session->id, 'type' => Mouvement::RETOUR, 'mode' => $mode, 'montant' => $avoir->total_ttc,
                    'motif' => 'Retour ' . $vente->reference() . ' (' . $avoir->numero . ') : ' . mb_substr($motif, 0, 150), 'justificatif' => $avoir->numero,
                    'retour_id' => $retour->id, 'user_id' => $user->id,
                ]);
                if ($vente->client_id && ($client = $vente->client)) {
                    $this->interactions->enregistrer($client, ['type' => 'note', 'resume' => 'Retour en caisse ' . $vente->reference() . ' : avoir ' . $avoir->numero . ' de ' . Money::fcfa($avoir->total_ttc) . '.'], $user->id);
                }
                $this->audit->noter('retour', 'vente', $vente->id, $vente->reference() . ' : ' . Money::fcfa($avoir->total_ttc) . ' (' . $avoir->numero . ') - ' . $motif, $user->id);

                return $retour->refresh();
            });
        } catch (FacturationException $e) {
            throw new CaisseException($e->getMessage(), 0, $e);
        }
    }

    /**
     * Quantités à créditer par ligne de FACTURE. La remise globale est créditée au prorata de la valeur des articles rendus
     * (le client ne se fait pas rembourser plus que ce qu'il a réellement payé).
     *
     * @param \Illuminate\Support\Collection<int, VenteLigne> $lignes
     * @param array<int, int> $restants quantités encore créditables par ligne de facture pro forma (millièmes)
     * @return array<int, string> [id ligne facture => quantité]
     */
    private function quantitesFacture($lignes, ?array $quantites, array $restants): array
    {
        $aCrediter = [];
        $valeurRendue = '0';
        $valeurTotale = '0';
        $remise = null;
        foreach ($lignes as $l) {
            if ($l->type === 'remise') {
                $remise = $l;
                continue;
            }
            $restant = $restants[$l->ligne_document_id] ?? 0;
            $demande = $quantites === null ? $restant : Decimals::scaled($quantites[$l->id] ?? 0, 3);
            if ($demande < 0 || $demande > $restant) {
                throw new CaisseException('« ' . $l->designation . ' » : la quantité retournée dépasse ce qui reste à rendre.');
            }
            if ($demande > 0) {
                $aCrediter[$l->ligne_document_id] = Decimals::texte($demande, 3);
                $valeurRendue = bcadd($valeurRendue, bcdiv(bcmul((string) $l->total_ht, (string) $demande), (string) Decimals::scaled($l->quantite, 3), 6), 6);
            }
            $valeurTotale = bcadd($valeurTotale, (string) $l->total_ht, 6);
        }
        if ($aCrediter === []) {
            throw new CaisseException('Aucune quantité à retourner.');
        }
        if ($remise !== null && bccomp($valeurTotale, '0', 6) > 0) {
            $restantRemise = $restants[$remise->ligne_document_id] ?? 0;
            $toutRendu = collect($lignes)->where('type', 'article')->every(fn ($l) => (Decimals::scaled($aCrediter[$l->ligne_document_id] ?? 0, 3)) === ($restants[$l->ligne_document_id] ?? 0));
            $fraction = $toutRendu ? $restantRemise : min($restantRemise, (int) bcadd(bcdiv(bcmul($valeurRendue, '1000'), $valeurTotale, 6), '0.5', 0));
            if ($fraction > 0) {
                $aCrediter[$remise->ligne_document_id] = Decimals::texte($fraction, 3);
            }
        }

        return $aCrediter;
    }

    /** @return array{0: bool, 1: array<int, array<string, mixed>>} articles remis en stock ?, avertissements */
    private function remettreEnStock(int $avoirId, Vente $vente, $lignes, array $aCrediter, User $user): array
    {
        $avertissements = [];
        $remis = false;
        $emplacement = $vente->pointVente()->value('emplacement_id');
        foreach ($lignes as $l) {
            $quantite = $aCrediter[$l->ligne_document_id] ?? null;
            if (! $l->suivi || $l->article_id === null || $quantite === null) {
                continue;
            }
            if (! $emplacement) {
                $avertissements[] = ['type' => 'stock_non_restitue', 'article' => $l->designation];
                continue;
            }
            $this->stock->restituerPourCaisse($l->article_id, $quantite, (int) $emplacement, 'caisse:retour:' . $avoirId . ':' . $l->id, 'Retour ' . $vente->reference(), $user->id);
            $remis = true;
        }

        return [$remis, $avertissements];
    }
}
