<?php

namespace App\Services\Compta;

use App\Exceptions\Compta\ComptaException;
use App\Models\Compta\Compte;
use App\Models\Compta\Depense;
use App\Models\Compta\Ecriture;
use App\Models\Stock\Fournisseur;
use App\Services\Facturation\Parametres;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Dépenses et charges courantes (loyer, électricité, transport, salaires…) via un formulaire simplifié, et règlements
 * manuels de fournisseurs. La dépense génère son écriture (Comptabilisation::depense) ; le justificatif est conservé
 * dans le stockage PRIVÉ (jamais accessible par une URL publique).
 */
class DepenseService
{
    public function __construct(
        private Comptabilisation $compta,
        private JournalEntryService $ecritures,
        private AccountMapping $mapping,
        private Parametres $facturation,
        private ComptaAudit $audit,
    ) {
    }

    /** Taux de TVA proposé par défaut : celui des paramètres de facturation (0 si l'entreprise n'est pas assujettie). */
    public function tauxParDefaut(): string
    {
        return $this->facturation->tauxTva();
    }

    /**
     * @param array{date_depense: string, libelle: string, compte_id: int, montant_ttc: int, tva_taux?: string|float|int|null, mode: string, fournisseur_id?: ?int, reference?: ?string, notes?: ?string} $d
     * @return array{depense: Depense, ecriture: Ecriture}
     */
    public function enregistrer(array $d, ?UploadedFile $justificatif, ?int $userId): array
    {
        $compte = Compte::imputables()->where('classe', 6)->find($d['compte_id']);
        if ($compte === null) {
            throw new ComptaException('Choisissez un compte de charge (classe 6) actif.');
        }
        if (! array_key_exists($d['mode'], Depense::MODES)) {
            throw new ComptaException('Mode de règlement inconnu.');
        }
        $fournisseurId = ! empty($d['fournisseur_id']) ? (int) $d['fournisseur_id'] : null;
        if ($d['mode'] === 'credit' && ($fournisseurId === null || ! Fournisseur::whereKey($fournisseurId)->exists())) {
            throw new ComptaException('Une dépense à payer plus tard exige un fournisseur : c’est lui que vous devrez régler.');
        }
        $ttc = (int) $d['montant_ttc'];
        if ($ttc < 1) {
            throw new ComptaException('Le montant doit être supérieur à zéro.');
        }
        $taux = (string) ($d['tva_taux'] ?? '0');
        [$ht, $tva] = $this->decomposer($ttc, $taux);
        $chemin = $justificatif?->store('compta/justificatifs');

        try {
            return DB::transaction(function () use ($d, $compte, $fournisseurId, $ttc, $ht, $tva, $taux, $chemin, $userId) {
                $depense = Depense::create([
                    'date_depense' => $d['date_depense'], 'libelle' => mb_substr(trim($d['libelle']), 0, 190), 'compte_id' => $compte->id, 'fournisseur_id' => $fournisseurId,
                    'montant_ht' => $ht, 'tva_taux' => $taux, 'montant_tva' => $tva, 'montant_ttc' => $ttc, 'mode' => $d['mode'],
                    'reference' => $d['reference'] ?? null, 'justificatif' => $chemin, 'notes' => $d['notes'] ?? null, 'created_by' => $userId,
                ]);
                $ecriture = $this->compta->depense($depense, $userId);
                $this->audit->noter('depense', 'depense', $depense->id, $depense->libelle . ' : ' . $ttc . ' FCFA', $userId);

                return ['depense' => $depense, 'ecriture' => $ecriture];
            });
        } catch (\Throwable $e) {
            if ($chemin !== null) {
                Storage::delete($chemin);
            }
            throw $e;
        }
    }

    /** @return array{0: int, 1: int} [hors taxes, TVA] à partir du TTC, arrondis au franc (demi supérieur), TVA = TTC − HT */
    public function decomposer(int $ttc, string $taux): array
    {
        if (bccomp($taux, '0', 2) <= 0) {
            return [$ttc, 0];
        }
        $ht = (int) bcadd(bcdiv(bcmul((string) $ttc, '100', 6), bcadd('100', $taux, 6), 6), '0.5', 0);

        return [$ht, $ttc - $ht];
    }

    /** Règlement d'un fournisseur : débit 401 (auxiliaire du fournisseur), crédit du compte du mode de règlement. */
    public function reglerFournisseur(int $fournisseurId, int $montant, string $date, string $mode, ?string $reference, ?int $userId): Ecriture
    {
        $fournisseur = Fournisseur::findOrFail($fournisseurId);
        if ($montant < 1) {
            throw new ComptaException('Le montant doit être supérieur à zéro.');
        }
        $compteMode = $this->mapping->code('paiement.' . $mode);
        if (! in_array($mode, ['especes', 'mobile_money', 'virement', 'carte', 'cheque'], true) || $compteMode === null) {
            throw new ComptaException('Aucun compte de trésorerie n’est configuré pour ce mode de règlement.');
        }
        $libelle = 'Règlement fournisseur ' . $fournisseur->raison_sociale;

        return DB::transaction(function () use ($fournisseur, $montant, $date, $mode, $reference, $compteMode, $libelle, $userId) {
            $ecriture = $this->ecritures->creerBrouillon([
                'journal' => AccountMapping::JOURNAL_PAR_MODE[$mode] ?? 'BQ', 'date_ecriture' => $date, 'piece' => $reference, 'libelle' => $libelle,
            ], [
                ['compte' => $this->mapping->code('fournisseur'), 'debit' => $montant, 'libelle' => $libelle, 'tiers_type' => 'fournisseur', 'tiers_id' => $fournisseur->id],
                ['compte' => $compteMode, 'credit' => $montant, 'libelle' => $libelle],
            ], $userId);

            return $this->ecritures->valider($ecriture, $userId);
        });
    }
}
