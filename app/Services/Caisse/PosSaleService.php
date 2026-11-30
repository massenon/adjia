<?php

namespace App\Services\Caisse;

use App\Exceptions\Caisse\CaisseException;
use App\Exceptions\Facturation\FacturationException;
use App\Models\Admin\Product;
use App\Models\Caisse\PointVente;
use App\Models\Caisse\Session;
use App\Models\Caisse\Vente;
use App\Models\Crm\Client;
use App\Models\Facturation\Document;
use App\Models\User;
use App\Services\Crm\InteractionService;
use App\Services\Facturation\DocumentService;
use App\Services\Facturation\Journal;
use App\Services\Facturation\NumberingService;
use App\Services\Facturation\Parametres;
use App\Services\Facturation\PaymentService;
use App\Services\Facturation\TotalsCalculator;
use App\Services\Stock\SaleStockAdapter;
use App\Support\Crm\PhoneNumber;
use App\Support\Facturation\Decimals;
use App\Support\Facturation\Money;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Validation d'une vente de caisse. En UNE transaction : numéro de ticket, facture émise puis payée (module Facturation, numéro
 * sans trou, immuable), paiements par mode, sortie de stock des seuls articles suivis, interaction CRM. Idempotent par UUID :
 * rejouer la même vente renvoie la vente déjà créée sans rien écrire. Tous les montants sont recalculés ici, en entiers.
 */
class PosSaleService
{
    public function __construct(
        private TotalsCalculator $totaux,
        private DocumentService $documents,
        private PaymentService $paiements,
        private NumberingService $numerotation,
        private Parametres $parametres,
        private CaisseSettings $reglages,
        private SaleStockAdapter $stock,
        private InteractionService $interactions,
        private Journal $journalFacture,
        private Audit $audit,
    ) {
    }

    /**
     * @param array<string, mixed> $d vente telle que l'envoie l'appareil (voir docs/CAISSE.md)
     * @return array{0: Vente, 1: bool} la vente et « déjà enregistrée »
     */
    public function valider(array $d, User $user): array
    {
        if ($existante = $this->existante($d['uuid'])) {
            return [$existante, true];
        }
        try {
            return [DB::transaction(fn () => $this->creer($d, $user)), false];
        } catch (QueryException $e) {
            // Deux envois simultanés du même UUID : le second échoue sur l'unicité et reprend la vente du premier.
            if ($existante = $this->existante($d['uuid'])) {
                return [$existante, true];
            }
            throw $e;
        } catch (FacturationException $e) {
            throw new CaisseException($e->getMessage(), 0, $e);
        }
    }

    private function existante(string $uuid): ?Vente
    {
        return Vente::where('uuid', $uuid)->first();
    }

    private function creer(array $d, User $user): Vente
    {
        $horsLigne = (bool) ($d['hors_ligne'] ?? false);
        $avertissements = [];
        $pv = PointVente::find($d['point_vente_id'] ?? 0);
        if ($pv === null || ! $pv->actif) {
            throw new CaisseException('Point de vente inconnu ou désactivé.');
        }
        $session = $this->session($pv, $user, $d['session_id'] ?? null, $avertissements);

        [$lignes, $remises] = $this->lignes($d['lignes'] ?? [], $horsLigne, $user, $avertissements);
        $tvaActive = $this->parametres->tvaActive();
        $calcul = $this->totaux->calculer($lignes, $tvaActive);
        $remiseGlobale = $this->remiseGlobale($d['remise_globale'] ?? null, $calcul['total_ht'], $user);
        if ($remiseGlobale['montant'] > 0) {
            $lignes[] = ['type' => 'remise', 'designation' => 'Remise globale', 'quantite' => '1', 'prix_unitaire' => -$remiseGlobale['montant'], 'remise' => 0, 'tva_taux' => $this->parametres->tauxTva()];
            $calcul = $this->totaux->calculer($lignes, $tvaActive);
        }
        $total = $calcul['total_ttc'];
        if ($total < 1) {
            throw new CaisseException('Le total de la vente doit être supérieur à zéro.');
        }
        $paiements = $this->paiements($d['paiements'] ?? [], $total);

        [$client, $clientNom, $clientTel] = $this->client($d['client'] ?? null);

        $ticket = $this->numerotation->prochain('ticket', null, 'TK');
        $facture = $this->facture($lignes, $client, $clientNom, $clientTel, $ticket['numero'], $d['note'] ?? null, $user);

        $suivis = $this->sortirStock($lignes, $d['uuid'], $ticket['numero'], $pv, $user, $avertissements);

        $vente = Vente::create([
            'uuid' => $d['uuid'], 'ticket_numero' => $ticket['numero'], 'ticket_annee' => $ticket['annee'], 'ticket_sequence' => $ticket['sequence'],
            'numero_provisoire' => isset($d['numero_provisoire']) ? mb_substr((string) $d['numero_provisoire'], 0, 30) : null,
            'session_id' => $session->id, 'point_vente_id' => $pv->id, 'caissier_id' => $user->id, 'document_id' => $facture->id,
            'client_id' => $client?->id, 'client_nom' => $clientNom, 'client_telephone' => $clientTel,
            'sous_total' => $calcul['sous_total_brut'] + $remiseGlobale['montant'], 'remise_totale' => $calcul['remise_total'] + $remiseGlobale['montant'],
            'total_ht' => $calcul['total_ht'], 'total_tva' => $calcul['total_tva'], 'total_ttc' => $total,
            'montant_recu' => $paiements['recu_especes'], 'rendu' => $paiements['rendu'],
            'remise_globale_type' => $remiseGlobale['type'], 'remise_globale_valeur' => $remiseGlobale['valeur'],
            'note' => isset($d['note']) ? mb_substr(trim((string) $d['note']), 0, 1000) ?: null : null,
            'avertissements' => $avertissements ?: null, 'hors_ligne' => $horsLigne, 'vendu_le' => $this->dateVente($d['vendu_le'] ?? null), 'synchronise_le' => now(),
        ]);

        $this->enregistrerLignes($vente, $lignes, $calcul, $facture, $suivis);
        $this->encaisser($vente, $facture, $paiements['lignes'], $user);

        if ($client) {
            $this->interactions->enregistrer($client, ['type' => 'note', 'resume' => 'Achat en caisse ' . $vente->ticket_numero . ' : ' . Money::fcfa($total) . ' (facture ' . $facture->numero . ').'], $user->id);
        }
        $this->journalFacture->noter($facture, 'caisse', 'Vente en caisse ' . $vente->ticket_numero . ($horsLigne ? ' (saisie hors ligne)' : ''), $user->id);
        if ($remises > 0 || $remiseGlobale['montant'] > 0) {
            $this->audit->noter('remise', 'vente', $vente->id, $vente->ticket_numero . ' : remises ' . Money::fcfa($calcul['remise_total'] + $remiseGlobale['montant']), $user->id);
        }

        return $vente->load(['lignes', 'paiements', 'document']);
    }

    /** Session ouverte du point de vente, qui doit appartenir au caissier. Une session déjà clôturée n'est jamais réutilisée. */
    private function session(PointVente $pv, User $user, mixed $sessionId, array &$avertissements): Session
    {
        $session = Session::where('point_vente_id', $pv->id)->where('statut', Session::OUVERTE)->lockForUpdate()->first();
        if ($session === null) {
            throw new CaisseException('Aucune caisse ouverte sur « ' . $pv->nom . ' » : ouvrez la caisse puis renvoyez la vente.');
        }
        if ($session->caissier_id !== $user->id) {
            throw new CaisseException('La caisse « ' . $pv->nom . ' » est ouverte par un autre caissier.');
        }
        if ($sessionId && (int) $sessionId !== $session->id) {
            $avertissements[] = ['type' => 'session_rattachee', 'detail' => 'La session d’origine était clôturée : vente rattachée à la session ouverte.'];
        }

        return $session;
    }

    /**
     * @return array{0: array<int, array<string, mixed>>, 1: int} lignes de facture pro forma (avec clé « type »), nombre de lignes remisées
     */
    private function lignes(array $entrees, bool $horsLigne, User $user, array &$avertissements): array
    {
        if ($entrees === []) {
            throw new CaisseException('Le panier est vide.');
        }
        $produits = Product::whereIn('id', collect($entrees)->pluck('produit_id')->filter()->map(fn ($i) => (int) $i)->all())->get()->keyBy('id');
        $taux = $this->parametres->tauxTva();
        $lignes = [];
        $remises = 0;

        foreach (array_values($entrees) as $i => $e) {
            $n = $i + 1;
            $quantite = Decimals::scaled($e['quantite'] ?? 0, 3);
            if ($quantite < 1 || $quantite > Decimals::scaled(TotalsCalculator::QUANTITE_MAX, 3)) {
                throw new CaisseException('Ligne ' . $n . ' : quantité invalide.');
            }
            $remise = Decimals::scaled($e['remise'] ?? 0, 2);
            if ($remise < 0 || $remise > 10000) {
                throw new CaisseException('Ligne ' . $n . ' : remise invalide.');
            }
            if ($remise > 0) {
                $remises++;
                if (! $user->can('caisse-remise')) {
                    throw new CaisseException('Ligne ' . $n . ' : vous n’avez pas le droit d’accorder une remise.');
                }
                if ($remise > $this->reglages->plafondLigne()) {
                    throw new CaisseException('Ligne ' . $n . ' : la remise dépasse le plafond autorisé (' . Decimals::texte($this->reglages->plafondLigne(), 2) . ' %).');
                }
            }

            if (! empty($e['produit_id'])) {
                $produit = $produits[(int) $e['produit_id']] ?? throw new CaisseException('Ligne ' . $n . ' : produit introuvable.');
                $prix = Decimals::scaled((float) $produit->Discount_Price > 0 ? $produit->Discount_Price : $produit->Price, 0);
                $envoye = isset($e['prix_unitaire']) ? (int) $e['prix_unitaire'] : $prix;
                if ($envoye !== $prix) {
                    // Hors ligne, le client a payé le prix affiché par l'appareil : on le respecte et on le signale. En ligne, le prix serveur prime.
                    $avertissements[] = ['type' => 'prix_different', 'article' => (string) ($produit->fr_Product_Name ?: $produit->en_Product_Name), 'catalogue' => $prix, 'vendu' => $horsLigne ? $envoye : $prix];
                    $prix = $horsLigne ? $envoye : $prix;
                }
                $ligne = ['type' => 'article', 'produit_id' => $produit->id, 'designation' => mb_substr((string) ($produit->fr_Product_Name ?: $produit->en_Product_Name), 0, 190), 'libre' => false];
            } else {
                $designation = trim((string) ($e['designation'] ?? ''));
                if ($designation === '') {
                    throw new CaisseException('Ligne ' . $n . ' : indiquez la désignation de la ligne libre.');
                }
                $prix = (int) ($e['prix_unitaire'] ?? -1);
                $ligne = ['type' => 'article', 'produit_id' => null, 'designation' => mb_substr($designation, 0, 190), 'libre' => true];
            }
            if ($prix < 0 || $prix > TotalsCalculator::PRIX_MAX) {
                throw new CaisseException('Ligne ' . $n . ' : prix invalide.');
            }
            $lignes[] = $ligne + ['quantite' => Decimals::texte($quantite, 3), 'prix_unitaire' => $prix, 'remise' => Decimals::texte($remise, 2), 'tva_taux' => $taux];
        }

        return [$lignes, $remises];
    }

    /** @return array{montant: int, type: ?string, valeur: ?string} montant HT de la remise globale */
    private function remiseGlobale(?array $r, int $htLignes, User $user): array
    {
        $aucune = ['montant' => 0, 'type' => null, 'valeur' => null];
        if (empty($r) || (string) ($r['valeur'] ?? '0') === '0' || (string) ($r['valeur'] ?? '') === '') {
            return $aucune;
        }
        if (! $user->can('caisse-remise')) {
            throw new CaisseException('Vous n’avez pas le droit d’accorder une remise.');
        }
        $type = $r['type'] ?? '';
        if ($type === 'pct') {
            $pct = Decimals::scaled($r['valeur'], 2);
            $montant = Decimals::diviser(bcmul((string) $htLignes, (string) $pct), '10000');
            $valeur = Decimals::texte($pct, 2);
        } elseif ($type === 'montant') {
            $montant = (int) $r['valeur'];
            $pct = $htLignes > 0 ? Decimals::diviser(bcmul((string) $montant, '10000'), (string) $htLignes) : 10001;
            $valeur = (string) $montant;
        } else {
            throw new CaisseException('Type de remise globale inconnu.');
        }
        if ($montant < 0 || $montant >= $htLignes) {
            throw new CaisseException('La remise globale doit rester inférieure au total.');
        }
        if ($pct > $this->reglages->plafondGlobal()) {
            throw new CaisseException('La remise globale dépasse le plafond autorisé (' . Decimals::texte($this->reglages->plafondGlobal(), 2) . ' %).');
        }

        return ['montant' => $montant, 'type' => $type, 'valeur' => $valeur];
    }

    /**
     * Répartition de l'encaissement : les modes sans rendu doivent être exacts, les espèces complètent et rendent la monnaie.
     *
     * @return array{lignes: array<int, array<string, mixed>>, recu_especes: int, rendu: int}
     */
    private function paiements(array $entrees, int $total): array
    {
        $modes = $this->reglages->modes();
        $autres = [];
        $recuEspeces = 0;
        foreach ($entrees as $p) {
            $mode = (string) ($p['mode'] ?? '');
            $montant = (int) ($p['montant'] ?? 0);
            if (! isset($modes[$mode])) {
                throw new CaisseException('Mode de paiement inconnu.');
            }
            if ($montant < 1) {
                throw new CaisseException('Chaque paiement doit être supérieur à zéro.');
            }
            if ($mode === 'especes') {
                $recuEspeces += $montant;
                continue;
            }
            $reference = trim((string) ($p['reference'] ?? ''));
            if ($modes[$mode]['reference'] && $reference === '') {
                throw new CaisseException('Saisissez la référence de la transaction (' . $modes[$mode]['label'] . ').');
            }
            $operateur = null;
            if ($mode === 'mobile_money') {
                $operateur = (string) ($p['operateur'] ?? '');
                if (! in_array($operateur, ['mtn', 'moov'], true)) {
                    throw new CaisseException('Indiquez l’opérateur Mobile Money (MTN ou Moov).');
                }
            }
            $autres[] = ['mode' => $mode, 'montant' => $montant, 'recu' => null, 'rendu' => 0, 'reference' => mb_substr($reference, 0, 120) ?: null, 'operateur' => $operateur];
        }

        $horsEspeces = array_sum(array_column($autres, 'montant'));
        if ($horsEspeces > $total) {
            throw new CaisseException('Les paiements hors espèces dépassent le total de la vente.');
        }
        $restant = $total - $horsEspeces;
        if ($recuEspeces < $restant) {
            throw new CaisseException('Paiement insuffisant : il manque ' . Money::fcfa($restant - $recuEspeces) . '.');
        }
        $lignes = $autres;
        $rendu = 0;
        if ($recuEspeces > 0) {
            if ($restant === 0) {
                throw new CaisseException('Espèces remises alors que la vente est déjà intégralement payée.');
            }
            $rendu = $recuEspeces - $restant;
            array_unshift($lignes, ['mode' => 'especes', 'montant' => $restant, 'recu' => $recuEspeces, 'rendu' => $rendu, 'reference' => null, 'operateur' => null]);
        }

        return ['lignes' => $lignes, 'recu_especes' => $recuEspeces, 'rendu' => $rendu];
    }

    /** @return array{0: ?Client, 1: ?string, 2: ?string} client CRM (retrouvé par id ou téléphone, sinon créé), nom, téléphone */
    private function client(?array $c): array
    {
        if (empty($c)) {
            return [null, null, null];
        }
        if (! empty($c['id'])) {
            $client = Client::find((int) $c['id']) ?? throw new CaisseException('Client introuvable dans le CRM.');

            return [$client, $client->nom, $client->whatsapp ?: $client->telephone];
        }
        $nom = trim((string) ($c['nom'] ?? ''));
        $telephone = PhoneNumber::normalize($c['telephone'] ?? null);
        if ($nom === '' && $telephone === null) {
            return [null, null, null];
        }
        $client = $telephone ? Client::where('telephone', $telephone)->orWhere('whatsapp', $telephone)->first() : null;
        $client ??= Client::create(['nom' => mb_substr($nom !== '' ? $nom : 'Client comptoir', 0, 150), 'telephone' => $telephone, 'source' => 'boutique', 'statut' => 'actif']);

        return [$client, $client->nom, $telephone ?? $client->telephone];
    }

    private function facture(array $lignes, ?Client $client, ?string $nom, ?string $tel, string $ticket, ?string $note, User $user): Document
    {
        $facture = $this->documents->enregistrer(null, Document::FACTURE, [
            'client_id' => $client?->id,
            'client_nom' => $nom ?: 'Client comptoir',
            'client_entreprise' => $client?->entreprise,
            'client_email' => $client?->email,
            'client_telephone' => $tel,
            'objet' => 'Vente en caisse ' . $ticket,
            'notes' => 'Ticket de caisse ' . $ticket . ($note ? "\n" . Str::limit(trim($note), 500, '') : ''),
        ], array_map(fn (array $l) => [
            'designation' => $l['designation'], 'quantite' => $l['quantite'], 'unite' => 'unité', 'prix_unitaire' => $l['prix_unitaire'],
            'remise' => $l['remise'], 'tva_taux' => $l['tva_taux'], 'produit_id' => $l['produit_id'] ?? null,
        ], $lignes), $user->id);

        return $this->documents->emettre($facture, $user->id);
    }

    /**
     * Sortie de stock des seuls articles suivis. Un stock insuffisant avertit sans bloquer (la vente est déjà encaissée).
     *
     * @return array<int, array{article_id: ?int, avertissement: ?array<string, mixed>}>
     */
    private function sortirStock(array $lignes, string $uuid, string $ticket, PointVente $pv, User $user, array &$avertissements): array
    {
        $resultats = [];
        foreach ($lignes as $i => $l) {
            $resultats[$i] = ['article_id' => null, 'avertissement' => null];
            if ($l['type'] === 'article' && ! empty($l['produit_id'])) {
                $resultats[$i] = $this->stock->sortirPourCaisse((int) $l['produit_id'], $l['quantite'], $pv->emplacement_id, 'caisse:' . $uuid . ':' . $i, 'Caisse ' . $ticket, $user->id);
                if ($resultats[$i]['avertissement']) {
                    $avertissements[] = $resultats[$i]['avertissement'];
                }
            }
        }

        return $resultats;
    }

    private function enregistrerLignes(Vente $vente, array $lignes, array $calcul, Document $facture, array $suivis): void
    {
        $idsFacture = $facture->lignes()->orderBy('position')->pluck('id')->all();
        foreach ($lignes as $i => $l) {
            $vente->lignes()->create([
                'type' => $l['type'], 'produit_id' => $l['produit_id'] ?? null, 'article_id' => $suivis[$i]['article_id'],
                'designation' => $l['designation'], 'quantite' => $l['quantite'], 'prix_unitaire' => $l['prix_unitaire'], 'remise' => $l['remise'],
                'total_ht' => $calcul['lignes'][$i]['total_ht'], 'libre' => (bool) ($l['libre'] ?? false),
                'suivi' => $suivis[$i]['article_id'] !== null && $suivis[$i]['avertissement'] === null, 'ligne_document_id' => $idsFacture[$i] ?? null,
            ]);
        }
    }

    /** Enregistre chaque paiement dans la facture pro forma (Facturation) et dans la vente. */
    private function encaisser(Vente $vente, Document $facture, array $lignes, User $user): void
    {
        foreach ($lignes as $p) {
            $reference = trim(($p['operateur'] ? strtoupper($p['operateur']) . ' ' : '') . ($p['reference'] ?? ''));
            $paiement = $this->paiements->enregistrer($facture, [
                'montant' => $p['montant'], 'date_paiement' => $vente->vendu_le->toDateString(), 'mode' => $p['mode'],
                'reference' => $reference !== '' ? $reference : null, 'notes' => 'Caisse ' . $vente->ticket_numero,
            ], $user->id);
            $vente->paiements()->create($p + ['paiement_document_id' => $paiement->id]);
        }
    }

    /** Heure de la vente envoyée par l'appareil, bornée à « maintenant » (une horloge en avance ne date pas une vente dans le futur). */
    private function dateVente(?string $iso): \Carbon\Carbon
    {
        try {
            $date = $iso ? \Carbon\Carbon::parse($iso) : now();
        } catch (\Throwable) {
            return now();
        }

        return $date->isFuture() ? now() : $date;
    }
}
