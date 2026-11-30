<?php

namespace App\Services\Facturation;

use App\Exceptions\Facturation\FacturationException;
use App\Models\Admin\Order;
use App\Models\Admin\Product;
use App\Models\Crm\Client;
use App\Models\Crm\Opportunite;
use App\Models\DevisDemande;
use App\Models\Facturation\Document;
use App\Models\Facturation\Ligne;
use App\Support\Facturation\Decimals;
use App\Support\Facturation\Money;
use App\Support\Quote\QuoteServices;
use Illuminate\Support\Facades\DB;

/**
 * Construit des brouillons pré-remplis : devis depuis une demande du site, une opportunité CRM ou un produit,
 * facture depuis un devis accepté ou une commande de la boutique, avoir (total ou partiel) depuis une facture pro forma.
 * Les documents créés sont des COPIES figées : modifier la source ensuite ne les change pas.
 */
class InvoiceFactory
{
    public function __construct(
        private DocumentService $documents,
        private Parametres $parametres,
        private TotalsCalculator $totaux,
        private Journal $journal,
    ) {
    }

    public function devisDepuisDemande(DevisDemande $demande, ?int $userId): Document
    {
        if (Document::where('devis_demande_id', $demande->id)->exists()) {
            throw new FacturationException('Un devis existe déjà pour cette demande.');
        }
        $service = QuoteServices::label($demande->service);
        $designation = $demande->produit ?: $service;
        $description = implode("\n", array_filter([
            $demande->dimensions ? 'Dimensions / quantité : ' . $demande->dimensions : null,
            $demande->message,
        ]));

        return $this->documents->enregistrer(null, Document::DEVIS, $this->coordonnees($demande->client) + [
            'client_nom' => $demande->client?->nom ?? 'Client à renseigner',
            'objet' => 'Devis : ' . $service,
            'devis_demande_id' => $demande->id,
            'opportunite_id' => $demande->opportunite_id,
        ], [$this->ligne($designation, 0, $description)], $userId);
    }

    public function devisDepuisOpportunite(Opportunite $opportunite, ?int $userId): Document
    {
        return $this->documents->enregistrer(null, Document::DEVIS, $this->coordonnees($opportunite->client) + [
            'client_nom' => $opportunite->client?->nom ?? 'Client à renseigner',
            'objet' => $opportunite->titre,
            'opportunite_id' => $opportunite->id,
        ], [$this->ligne($opportunite->titre, (int) $opportunite->montant)], $userId);
    }

    public function devisDepuisProduit(Product $produit, ?Client $client, ?int $userId): Document
    {
        $nom = $this->nomProduit($produit);

        return $this->documents->enregistrer(null, Document::DEVIS, $this->coordonnees($client) + [
            'client_nom' => $client?->nom ?? 'Client à renseigner',
            'objet' => 'Devis : ' . $nom,
        ], [$this->ligneProduit($produit)], $userId);
    }

    /** Ligne de document prête à l'emploi pour un produit du catalogue (utilisée aussi par l'éditeur). */
    public function ligneProduit(Product $produit): array
    {
        $prix = (float) $produit->Discount_Price > 0 ? $produit->Discount_Price : $produit->Price;
        $description = $produit->price_from ? 'Prix de départ : le prix final dépend de vos dimensions et options.' : null;

        return ['produit_id' => $produit->id] + $this->ligne($this->nomProduit($produit), Decimals::scaled($prix, 0), $description);
    }

    public function factureDepuisDevis(Document $devis, ?int $userId): Document
    {
        if (! $devis->estDevis() || $devis->statut !== 'accepte') {
            throw new FacturationException('Seul un devis accepté peut être converti en facture pro forma.');
        }

        return DB::transaction(function () use ($devis, $userId) {
            $devis = Document::whereKey($devis->id)->lockForUpdate()->firstOrFail();
            if (Document::where('parent_id', $devis->id)->where('type', Document::FACTURE)->exists()) {
                throw new FacturationException('Ce devis a déjà été converti en facture pro forma.');
            }
            $lignes = $devis->lignes->map(fn (Ligne $l) => [
                'designation' => $l->designation, 'description' => $l->description, 'quantite' => $l->quantite, 'unite' => $l->unite,
                'prix_unitaire' => $l->prix_unitaire, 'remise' => $l->remise, 'tva_taux' => $l->tva_taux, 'produit_id' => $l->produit_id,
            ])->all();

            $facture = $this->documents->enregistrer(null, Document::FACTURE, $devis->only([
                'client_id', 'client_nom', 'client_entreprise', 'client_adresse', 'client_email', 'client_telephone', 'client_ifu',
                'objet', 'notes', 'opportunite_id', 'order_id',
            ]) + ['parent_id' => $devis->id], $lignes, $userId);
            $this->journal->noter($devis, 'conversion', 'Converti en facture pro forma (brouillon n° ' . $facture->id . ')', $userId);

            return $facture;
        });
    }

    public function factureDepuisCommande(Order $commande, ?int $userId): Document
    {
        if (Document::where('order_id', $commande->id)->where('type', Document::FACTURE)->exists()) {
            throw new FacturationException('Une facture pro forma existe déjà pour cette commande.');
        }
        $commande->loadMissing('order_details', 'user');
        if ($commande->order_details->isEmpty()) {
            throw new FacturationException('Cette commande ne contient aucune ligne.');
        }

        $taux = $this->parametres->tauxTva();
        $lignes = $commande->order_details->map(fn ($d) => [
            'designation' => (string) ($d->Product_Name ?: 'Article'),
            'description' => implode(' · ', array_filter([$d->Size ? 'Taille : ' . $d->Size : null, $d->Color ? 'Couleur : ' . $d->Color : null])) ?: null,
            'quantite' => Decimals::texte(Decimals::scaled($d->Quantity, 3), 3),
            'unite' => 'unité',
            'prix_unitaire' => Decimals::scaled($d->Price, 0),
            'remise' => 0,
            'tva_taux' => $taux,
            'produit_id' => $d->Product_Id,
        ])->all();
        if ((float) $commande->Delivery_Charge > 0) {
            $lignes[] = $this->ligne('Frais de livraison', Decimals::scaled($commande->Delivery_Charge, 0));
        }
        if ((float) $commande->Coupon_Amount > 0) {
            $lignes[] = $this->ligne('Réduction (code promo)', -Decimals::scaled($commande->Coupon_Amount, 0));
        }

        $adresse = json_decode((string) $commande->billing_address, true) ?: [];
        $email = trim((string) ($adresse['email'] ?? $commande->user?->email ?? ''));
        $client = Client::where(function ($q) use ($commande, $email) {
            if ($commande->User_Id) {
                $q->orWhere('user_id', $commande->User_Id);
            }
            if ($email !== '') {
                $q->orWhere('email', mb_strtolower($email));
            }
        })->first();

        $attendu = Decimals::scaled($commande->Grand_Total, 0);
        $calcule = $this->totaux->calculer($lignes, $this->parametres->tvaActive())['total_ttc'];
        $notes = 'Commande boutique n° ' . ($commande->Order_Number ?: $commande->id) . '.';
        if ($calcule !== $attendu) {
            $notes .= ' Attention : le total de la commande (' . Money::fcfa($attendu) . ') diffère du total calculé de cette facture pro forma ; vérifiez la TVA avant d’émettre.';
        }

        // Les coordonnées saisies à la commande priment ; la fiche CRM complète les champs manquants.
        $coordonnees = array_filter([
            'client_nom' => trim((string) ($adresse['name'] ?? $commande->user?->name ?? '')),
            'client_adresse' => $adresse['street'] ?? null,
            'client_email' => $email,
            'client_telephone' => $adresse['phone'] ?? null,
        ]) + $this->coordonnees($client) + ['client_nom' => 'Client de la boutique'];

        return $this->documents->enregistrer(null, Document::FACTURE, $coordonnees + [
            'objet' => 'Commande boutique n° ' . ($commande->Order_Number ?: $commande->id),
            'notes' => $notes,
            'order_id' => $commande->id,
        ], $lignes, $userId);
    }

    /**
     * Brouillon d'avoir sur une facture pro forma émise.
     *
     * @param array<int|string, mixed>|null $quantites [id de ligne de facture pro forma => quantité à créditer] ; null = tout le restant
     */
    public function avoirDepuisFacture(Document $facture, ?array $quantites, string $motif, ?int $userId): Document
    {
        if (! $facture->estFacture() || $facture->estBrouillon() || $facture->statut === 'annulee') {
            throw new FacturationException('Un avoir se crée sur une facture pro forma émise non annulée.');
        }
        if (trim($motif) === '') {
            throw new FacturationException('Indiquez le motif de l’avoir.');
        }

        $restants = $this->quantitesRestantes($facture);
        $lignes = [];
        foreach ($facture->lignes as $l) {
            $restant = $restants[$l->id];
            $demande = $quantites === null ? $restant : Decimals::scaled($quantites[$l->id] ?? 0, 3);
            if ($demande > $restant) {
                throw new FacturationException('Ligne « ' . $l->designation . ' » : la quantité créditée dépasse le restant (' . Decimals::texte($restant, 3) . ').');
            }
            if ($demande > 0) {
                $lignes[] = [
                    'designation' => $l->designation, 'description' => $l->description, 'quantite' => Decimals::texte($demande, 3), 'unite' => $l->unite,
                    'prix_unitaire' => $l->prix_unitaire, 'remise' => $l->remise, 'tva_taux' => $l->tva_taux,
                    'produit_id' => $l->produit_id, 'ligne_source_id' => $l->id,
                ];
            }
        }
        if ($lignes === []) {
            throw new FacturationException('Aucune quantité à créditer : la facture pro forma est déjà entièrement couverte par des avoirs.');
        }

        $avoir = $this->documents->enregistrer(null, Document::AVOIR, $facture->only([
            'client_id', 'client_nom', 'client_entreprise', 'client_adresse', 'client_email', 'client_telephone', 'client_ifu',
        ]) + ['parent_id' => $facture->id, 'motif' => mb_substr(trim($motif), 0, 255), 'objet' => 'Avoir sur la facture pro forma ' . $facture->numero], $lignes, $userId);
        $this->journal->noter($facture, 'avoir', 'Brouillon d’avoir créé', $userId);

        return $avoir;
    }

    /** @return array<int, int> id de ligne => quantité encore créditable (millièmes), avoirs brouillons compris. */
    public function quantitesRestantes(Document $facture): array
    {
        $deja = Ligne::query()
            ->join('fact_documents', 'fact_documents.id', '=', 'fact_lignes.document_id')
            ->whereIn('fact_lignes.ligne_source_id', $facture->lignes->pluck('id'))
            ->where('fact_documents.type', Document::AVOIR)
            ->selectRaw('fact_lignes.ligne_source_id AS source, SUM(fact_lignes.quantite) AS total')
            ->groupBy('fact_lignes.ligne_source_id')
            ->pluck('total', 'source');

        $restants = [];
        foreach ($facture->lignes as $l) {
            $restants[$l->id] = max(0, Decimals::scaled($l->quantite, 3) - Decimals::scaled($deja[$l->id] ?? 0, 3));
        }

        return $restants;
    }

    /** Ligne standard : quantité 1, TVA par défaut des paramètres. */
    private function ligne(string $designation, int $prix, ?string $description = null): array
    {
        return [
            'designation' => mb_substr($designation, 0, 190), 'description' => $description ?: null, 'quantite' => '1', 'unite' => 'unité',
            'prix_unitaire' => $prix, 'remise' => 0, 'tva_taux' => $this->parametres->tauxTva(),
        ];
    }

    private function nomProduit(Product $produit): string
    {
        return (string) ($produit->fr_Product_Name ?: $produit->en_Product_Name);
    }

    /** Coordonnées figées du client CRM (à la création du brouillon). */
    private function coordonnees(?Client $client): array
    {
        if ($client === null) {
            return [];
        }

        return [
            'client_id' => $client->id,
            'client_nom' => $client->nom,
            'client_entreprise' => $client->entreprise,
            'client_adresse' => trim($client->adresse . ($client->ville ? ($client->adresse ? ', ' : '') . $client->ville : '')) ?: null,
            'client_email' => $client->email,
            'client_telephone' => $client->whatsapp ?: $client->telephone,
        ];
    }
}
