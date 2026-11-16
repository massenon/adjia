<?php

namespace App\Services\Compta\Posters;

use App\Models\Facturation\Document;
use App\Services\Compta\AccountMapping;
use App\Support\Facturation\Money;
use Illuminate\Support\Facades\DB;

/** Outils communs aux Posters : correspondances de comptes, tiers client/fournisseur, journal et compte de trésorerie par mode. */
abstract class Poster
{
    public function __construct(protected AccountMapping $mapping)
    {
    }

    /** @return array{type: string, id: int, nom: string} client de la facture (id 0 : client de passage sans fiche) */
    protected function tiersClient(Document $document): array
    {
        return ['type' => 'client', 'id' => (int) $document->client_id, 'nom' => $document->client_nom !== '' ? $document->client_nom : 'Client de passage'];
    }

    protected function compteTresorerie(string $mode): ?string
    {
        return $this->mapping->code('paiement.' . $mode);
    }

    protected function journalTresorerie(string $mode): string
    {
        return AccountMapping::JOURNAL_PAR_MODE[$mode] ?? 'BQ';
    }

    protected function libelleMode(string $mode): string
    {
        return \App\Models\Facturation\Paiement::MODES[$mode] ?? $mode;
    }

    /**
     * Ventilation du hors-taxes d'un document par compte de produit (clé de correspondance vente.*) :
     * ligne liée à un article de stock « produit fini » ou à un produit du catalogue = produit fabriqué ; article acheté revendu =
     * marchandise ; ligne libre = service.
     *
     * @return array<string, int> clé de correspondance => total HT net
     */
    protected function ventilation(Document $document): array
    {
        $lignes = $document->lignes;
        $produits = $lignes->pluck('produit_id')->filter()->unique()->all();
        $types = $produits === [] ? [] : DB::table('stock_articles')->whereIn('produit_id', $produits)->pluck('type', 'produit_id')->all();

        $par = [];
        foreach ($lignes as $ligne) {
            $cle = match (true) {
                $ligne->produit_id === null => 'vente.service',
                ($types[$ligne->produit_id] ?? 'produit_fini') === 'produit_fini' => 'vente.produit_fini',
                default => 'vente.marchandise',
            };
            $par[$cle] = ($par[$cle] ?? 0) + (int) $ligne->total_ht;
        }

        return $par;
    }

    /**
     * Écriture de vente (facture) ou d'annulation de vente (avoir) : client TTC, produits HT, TVA.
     * Pour un avoir, tous les sens sont inversés.
     */
    protected function ecritureDocument(Document $document, EcritureAPoster $e, bool $inverse): EcritureAPoster
    {
        $document->loadMissing('lignes');
        $tiers = $this->tiersClient($document);
        $sens = fn (int $montant) => $inverse ? [$montant, 0] : [0, $montant]; // [débit, crédit] d'un produit ou de la TVA
        [$clientDebit, $clientCredit] = $inverse ? [0, (int) $document->total_ttc] : [(int) $document->total_ttc, 0];

        $e->ligne($this->mapping->code('client'), $e->libelle, $clientDebit, $clientCredit, $tiers, 'Clients');
        $totalHt = 0;
        foreach ($this->ventilation($document) as $cle => $montant) {
            $totalHt += $montant;
            [$d, $c] = $sens($montant);
            // Un net négatif (remise supérieure aux ventes du compte) bascule de côté plutôt que de produire un montant négatif.
            $e->net($this->mapping->code($cle), 'Ventes', $d - $c, $this->mapping->tousLesLibelles()[$cle]);
        }
        [$tvaDebit, $tvaCredit] = $sens((int) $document->total_tva);
        $e->ligne($this->mapping->code('tva.collectee'), 'TVA collectée', $tvaDebit, $tvaCredit, null, 'TVA facturée sur ventes');

        if ($totalHt !== (int) $document->total_ht) {
            $e->message('Les lignes du document (' . Money::fcfa($totalHt) . ') ne correspondent pas à son total hors taxes (' . Money::fcfa($document->total_ht) . ').');
        }

        return $e;
    }
}
