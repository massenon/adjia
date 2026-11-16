<?php

namespace App\Services\Stock;

use App\Models\Stock\Article;
use App\Models\Stock\BonCommande;
use App\Models\Stock\BonCommandeLigne;
use App\Models\Stock\Emplacement;
use App\Models\Stock\Mouvement;
use App\Services\Facturation\NumberingService;
use App\Support\Facturation\Money;
use App\Support\Stock\Qty;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Cycle de vie d'un bon de commande fournisseur : brouillon (modifiable, sans numéro) → envoyé (numéro BC-AAAA-0001 attribué
 * à l'émission, sans trou) → reçu partiellement → reçu, ou annulé. Les réceptions créent les entrées de stock au prix de la ligne.
 */
class PurchaseOrderService
{
    public function __construct(
        private NumberingService $numerotation,
        private StockService $stock,
        private StockSettings $reglages,
        private ReorderPlanner $planificateur,
    ) {
    }

    /**
     * @param array{fournisseur_id: int, emplacement_id?: ?int, date_livraison_prevue?: ?string, conditions?: ?string, notes?: ?string} $entete
     * @param array<int, array{article_id: int, quantite: string, prix_unitaire: int}> $lignes
     */
    public function enregistrer(?BonCommande $bon, array $entete, array $lignes, ?int $userId): BonCommande
    {
        if ($lignes === []) {
            throw ValidationException::withMessages(['lignes' => 'Ajoutez au moins une ligne au bon de commande.']);
        }

        return DB::transaction(function () use ($bon, $entete, $lignes, $userId) {
            if ($bon !== null) {
                $bon = BonCommande::whereKey($bon->id)->lockForUpdate()->firstOrFail();
                if (! $bon->estBrouillon()) {
                    throw ValidationException::withMessages(['statut' => 'Seul un brouillon peut être modifié.']);
                }
                $bon->update($entete);
                $bon->lignes()->delete();
            } else {
                $bon = BonCommande::create($entete + ['statut' => BonCommande::BROUILLON, 'cree_par' => $userId]);
            }

            $articles = Article::with(['uniteStock', 'uniteAchat'])->whereIn('id', array_column($lignes, 'article_id'))->get()->keyBy('id');
            $total = 0;
            foreach ($lignes as $ligne) {
                $article = $articles[$ligne['article_id']];
                $quantite = Qty::norm($ligne['quantite']);
                $totalLigne = Qty::valeur($quantite, (int) $ligne['prix_unitaire']);
                $total += $totalLigne;
                $bon->lignes()->create([
                    'article_id' => $article->id,
                    'designation' => $article->nom,
                    'unite' => ($article->uniteAchat ?? $article->uniteStock)->symbole,
                    'coefficient' => $article->unite_achat_id ? $article->coefficient_achat : 1,
                    'quantite_commandee' => $quantite,
                    'prix_unitaire' => (int) $ligne['prix_unitaire'],
                    'total_ligne' => $totalLigne,
                ]);
            }
            $bon->forceFill(['total' => $total])->save();

            return $bon;
        });
    }

    /**
     * Crée un brouillon par fournisseur à partir des propositions de réapprovisionnement.
     *
     * @param array<int, int>|null $articleIds limiter à ces articles (null = toute la liste)
     * @return Collection<int, BonCommande>
     */
    public function creerDepuisPropositions(?array $articleIds, ?int $userId): Collection
    {
        $defaut = Emplacement::where('par_defaut', true)->value('id');

        return DB::transaction(fn () => $this->planificateur->parFournisseur($articleIds)->map(fn (Collection $propositions, int $fournisseurId) => $this->enregistrer(null, [
            'fournisseur_id' => $fournisseurId,
            'emplacement_id' => $defaut,
            'conditions' => $this->reglages->get('conditions_bc'),
            'notes' => 'Créé depuis la liste de réapprovisionnement.',
        ], $propositions->map(fn ($p) => [
            'article_id' => $p['article']->id,
            'quantite' => $p['quantite_achat'],
            'prix_unitaire' => (int) $p['prix']->prix_unitaire,
        ])->all(), $userId))->values());
    }

    /** Émission : attribue le numéro dans la même transaction que le changement de statut (aucun numéro consommé en cas d'échec). */
    public function emettre(BonCommande $bon): BonCommande
    {
        return DB::transaction(function () use ($bon) {
            $bon = BonCommande::whereKey($bon->id)->lockForUpdate()->firstOrFail();
            if (! $bon->estBrouillon() || ! $bon->lignes()->exists()) {
                throw ValidationException::withMessages(['statut' => 'Seul un brouillon contenant des lignes peut être émis.']);
            }
            $numero = $this->numerotation->prochain('bc', null, $this->reglages->get('prefixe_bc'));
            $bon->forceFill(['numero' => $numero['numero'], 'statut' => BonCommande::ENVOYE, 'date_emission' => today()])->save();

            return $bon;
        });
    }

    public function annuler(BonCommande $bon): BonCommande
    {
        return DB::transaction(function () use ($bon) {
            $bon = BonCommande::whereKey($bon->id)->lockForUpdate()->firstOrFail();
            if ($bon->statut !== BonCommande::ENVOYE && $bon->statut !== BonCommande::BROUILLON) {
                throw ValidationException::withMessages(['statut' => 'Un bon déjà reçu, même partiellement, ne peut plus être annulé.']);
            }
            $bon->forceFill(['statut' => BonCommande::ANNULE])->save();

            return $bon;
        });
    }

    public function supprimerBrouillon(BonCommande $bon): void
    {
        if (! $bon->estBrouillon()) {
            throw ValidationException::withMessages(['statut' => 'Seul un brouillon peut être supprimé.']);
        }
        $bon->delete();
    }

    /**
     * Réception totale ou partielle. Une entrée de stock est créée par ligne reçue, valorisée au prix d'achat converti
     * en unité de stock (le coût moyen et le dernier prix d'achat de l'article sont mis à jour).
     *
     * @param array<int, string|float|int> $quantites quantité reçue (en unités d'achat) par id de ligne
     * @param string|null $jeton jeton du formulaire : un second envoi du même formulaire est ignoré
     * @return array<int, Mouvement>
     */
    public function recevoir(BonCommande $bon, array $quantites, int $emplacementId, ?int $userId, ?string $jeton = null): array
    {
        return DB::transaction(function () use ($bon, $quantites, $emplacementId, $userId, $jeton) {
            $bon = BonCommande::whereKey($bon->id)->lockForUpdate()->firstOrFail();
            if (! $bon->estAttendu()) {
                throw ValidationException::withMessages(['statut' => 'Ce bon de commande n’attend pas de réception.']);
            }
            if ($jeton !== null && Mouvement::where('cle_idempotence', 'like', "bc:{$bon->id}:rec:{$jeton}:%")->exists()) {
                return [];
            }

            $lignes = $bon->lignes()->lockForUpdate()->get()->keyBy('id');
            $mouvements = [];
            foreach ($quantites as $ligneId => $saisie) {
                $quantite = trim((string) $saisie) === '' ? '0.000' : Qty::norm($saisie);
                if (! Qty::estPositif($quantite)) {
                    continue;
                }
                /** @var BonCommandeLigne|null $ligne */
                $ligne = $lignes[$ligneId] ?? null;
                if ($ligne === null || Qty::cmp($quantite, $ligne->reste()) > 0) {
                    throw ValidationException::withMessages(["quantites.$ligneId" => 'La quantité reçue dépasse ce qui reste à recevoir.']);
                }

                $coefficient = (string) $ligne->coefficient;
                $quantiteStock = Qty::mul($quantite, $coefficient);
                $cout = (int) bcadd(bcdiv((string) $ligne->prix_unitaire, $coefficient, 6), '0.5', 0);
                $mouvements[] = $this->stock->entree($ligne->article_id, $emplacementId, $quantiteStock, Mouvement::ENTREE_ACHAT, [
                    'cout' => $cout,
                    'reference' => $bon->numero,
                    'motif' => 'Réception du bon de commande ' . $bon->numero,
                    'user_id' => $userId,
                    'cle' => $jeton !== null ? "bc:{$bon->id}:rec:{$jeton}:l:{$ligne->id}" : null,
                ]);
                Article::whereKey($ligne->article_id)->update(['dernier_prix_achat' => $cout]);
                $ligne->forceFill(['quantite_recue' => Qty::add((string) $ligne->quantite_recue, $quantite)])->save();
            }
            if ($mouvements === []) {
                throw ValidationException::withMessages(['quantites' => 'Saisissez au moins une quantité reçue.']);
            }

            $complet = $lignes->every(fn (BonCommandeLigne $l) => ! Qty::estPositif($l->reste()));
            $bon->forceFill(['statut' => $complet ? BonCommande::RECU : BonCommande::PARTIEL])->save();

            return $mouvements;
        });
    }

    /** Lien WhatsApp pré-rempli vers le fournisseur (null si aucun numéro exploitable). */
    public function lienWhatsapp(BonCommande $bon): ?string
    {
        $numero = $bon->fournisseur->numeroWhatsapp();
        if ($numero === null || $bon->numero === null) {
            return null;
        }
        $message = 'Bonjour, voici notre bon de commande ' . $bon->numero . ' (' . $bon->lignes->count() . ' ligne(s), total ' . Money::fcfa($bon->total) . ')'
            . ($bon->date_livraison_prevue ? ', livraison souhaitée le ' . $bon->date_livraison_prevue->format('d/m/Y') : '') . '. Merci de nous confirmer sa réception et la date de livraison.';

        return 'https://wa.me/' . $numero . '?text=' . rawurlencode($message);
    }
}
