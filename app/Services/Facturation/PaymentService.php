<?php

namespace App\Services\Facturation;

use App\Exceptions\Facturation\FacturationException;
use App\Models\Facturation\Document;
use App\Models\Facturation\Paiement;
use App\Support\Facturation\Money;
use Illuminate\Support\Facades\DB;

/**
 * Encaissements d'une facture pro forma. Règle de solde : solde = total TTC − avoirs émis − paiements ; un paiement ne peut
 * jamais dépasser le solde (pas de sur-paiement). Le statut de la facture pro forma suit automatiquement le solde.
 */
class PaymentService
{
    public function __construct(private Journal $journal)
    {
    }

    /** @param array{montant: int|string, date_paiement: string, mode: string, reference?: ?string, notes?: ?string} $d */
    public function enregistrer(Document $facture, array $d, ?int $userId): Paiement
    {
        return DB::transaction(function () use ($facture, $d, $userId) {
            $facture = Document::whereKey($facture->id)->lockForUpdate()->firstOrFail();
            if (! $facture->estFacture() || ! in_array($facture->statut, ['emise', 'partiellement_payee'], true)) {
                throw new FacturationException('Seule une facture pro forma émise et non soldée peut recevoir un paiement.');
            }
            if (! array_key_exists($d['mode'] ?? '', Paiement::MODES)) {
                throw new FacturationException('Mode de paiement inconnu.');
            }
            $montant = (int) $d['montant'];
            if ($montant < 1) {
                throw new FacturationException('Le montant du paiement doit être supérieur à zéro.');
            }
            if ($montant > $facture->solde()) {
                throw new FacturationException('Le montant dépasse le solde restant dû (' . Money::fcfa($facture->solde()) . ').');
            }

            $paiement = Paiement::create([
                'document_id' => $facture->id,
                'montant' => $montant,
                'date_paiement' => $d['date_paiement'],
                'mode' => $d['mode'],
                'reference' => $d['reference'] ?? null,
                'notes' => $d['notes'] ?? null,
                'created_by' => $userId,
            ]);
            $this->recalculer($facture);
            $this->journal->noter($facture, 'paiement', Money::fcfa($montant) . ' (' . $paiement->libelleMode() . ')', $userId);

            return $paiement;
        });
    }

    public function supprimer(Paiement $paiement, ?int $userId): void
    {
        DB::transaction(function () use ($paiement, $userId) {
            $facture = Document::whereKey($paiement->document_id)->lockForUpdate()->firstOrFail();
            $paiement->delete();
            $this->recalculer($facture);
            $this->journal->noter($facture, 'paiement_supprime', Money::fcfa($paiement->montant), $userId);
        });
    }

    /** Recalcule paiements, avoirs et statut d'une facture pro forma émise (appelée aussi à l'émission d'un avoir). */
    public function recalculer(Document $facture): Document
    {
        if ($facture->estBrouillon()) {
            return $facture;
        }
        $paye = (int) Paiement::where('document_id', $facture->id)->sum('montant');
        $avoirs = (int) Document::where('parent_id', $facture->id)->where('type', Document::AVOIR)->where('statut', 'emis')->sum('total_ttc');

        $facture->montant_paye = $paye;
        $facture->montant_avoirs = $avoirs;
        $facture->statut = match (true) {
            $avoirs >= $facture->total_ttc => 'annulee',
            $facture->solde() <= 0 => 'payee',
            $paye > 0 => 'partiellement_payee',
            default => 'emise',
        };
        $facture->save();

        return $facture;
    }
}
