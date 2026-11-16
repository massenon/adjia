<?php

namespace App\Services\Compta;

use App\Exceptions\Compta\ComptaException;
use App\Models\Compta\Compte;
use App\Models\Compta\Ecriture;
use App\Models\Compta\Journal;
use App\Models\Compta\Ligne;
use App\Models\Crm\Client;
use App\Models\Stock\Fournisseur;
use App\Services\Facturation\NumberingService;
use App\Support\Facturation\Money;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Cœur de la partie double : création, validation (équilibre, comptes, exercice, période, numéro sans trou),
 * suppression d'un brouillon et extourne d'une écriture validée.
 *
 * Une ligne : compte (compte_id ou compte = code), debit, credit (entiers FCFA, un seul des deux), libelle, et pour un
 * compte client ou fournisseur : tiers_type + tiers_id (+ tiers_nom pour un client de passage).
 */
class JournalEntryService
{
    public function __construct(
        private NumberingService $numerotation,
        private ExerciceService $exercices,
        private ComptaSettings $reglages,
        private ComptaAudit $audit,
    ) {
    }

    /** @param array<string, mixed> $entete journal (code) ou journal_id, date_ecriture, piece, libelle, nature, source_type/source_id/source_event, message */
    public function creerBrouillon(array $entete, array $lignes, ?int $userId): Ecriture
    {
        return DB::transaction(function () use ($entete, $lignes, $userId) {
            $ecriture = new Ecriture();
            $this->remplir($ecriture, $entete, $lignes);
            $ecriture->created_by = $userId;
            $ecriture->save();
            $this->ecrireLignes($ecriture, $lignes);
            $this->audit->noter('ecriture_creee', 'ecriture', $ecriture->id, $ecriture->libelle, $userId);

            return $ecriture;
        });
    }

    public function modifierBrouillon(Ecriture $ecriture, array $entete, array $lignes, ?int $userId): Ecriture
    {
        return DB::transaction(function () use ($ecriture, $entete, $lignes, $userId) {
            $ecriture = Ecriture::whereKey($ecriture->id)->lockForUpdate()->firstOrFail();
            if ($ecriture->estValidee()) {
                throw new ComptaException('Une écriture validée ne peut plus être modifiée : extournez-la.');
            }
            $this->remplir($ecriture, $entete, $lignes);
            $ecriture->save();
            Ligne::where('ecriture_id', $ecriture->id)->delete();
            $this->ecrireLignes($ecriture, $lignes);
            $this->audit->noter('ecriture_modifiee', 'ecriture', $ecriture->id, $ecriture->libelle, $userId);

            return $ecriture;
        });
    }

    public function supprimerBrouillon(Ecriture $ecriture, ?int $userId): void
    {
        DB::transaction(function () use ($ecriture, $userId) {
            $ecriture = Ecriture::whereKey($ecriture->id)->lockForUpdate()->firstOrFail();
            if ($ecriture->estValidee()) {
                throw new ComptaException('Une écriture validée ne peut pas être supprimée : extournez-la.');
            }
            $ecriture->delete();
            $this->audit->noter('ecriture_supprimee', 'ecriture', $ecriture->id, $ecriture->libelle, $userId);
        });
    }

    /**
     * Valide : contrôle l'équilibre, les comptes, l'exercice ouvert et la période non verrouillée, puis attribue le numéro
     * (séquence sans trou par journal et exercice, dans la même transaction que le changement de statut).
     */
    public function valider(Ecriture $ecriture, ?int $userId): Ecriture
    {
        return DB::transaction(function () use ($ecriture, $userId) {
            $ecriture = Ecriture::whereKey($ecriture->id)->lockForUpdate()->firstOrFail();
            if ($ecriture->estValidee()) {
                return $ecriture;
            }
            $journal = Journal::findOrFail($ecriture->journal_id);
            if (! $journal->actif) {
                throw new ComptaException('Le journal ' . $journal->code . ' est désactivé.');
            }
            $lignes = Ligne::where('ecriture_id', $ecriture->id)->with('compte')->get();
            $this->controlerValidation($lignes);

            $exercice = $this->exercices->pourDate($ecriture->date_ecriture);
            if ($exercice === null) {
                throw new ComptaException('Aucun exercice ouvert ne couvre le ' . $ecriture->date_ecriture->format('d/m/Y') . ' : ouvrez ou clôturez l’exercice concerné (menu Exercices).');
            }
            $periode = $this->exercices->periodePour($exercice, $ecriture->date_ecriture);
            if ($periode === null || $periode->verrouillee) {
                throw new ComptaException('La période de ' . ($periode?->libelle ?? $ecriture->date_ecriture->format('m/Y')) . ' est verrouillée : aucune écriture n’y est acceptée.');
            }

            $numero = $this->numerotation->prochain('c' . $journal->code, $exercice->date_debut->year, $journal->code);
            $ecriture->fill([
                'exercice_id' => $exercice->id, 'periode_id' => $periode->id,
                'numero' => $journal->code . '-' . $numero['annee'] . '-' . str_pad((string) $numero['sequence'], $this->reglages->longueurSequence(), '0', STR_PAD_LEFT),
                'sequence' => $numero['sequence'], 'statut' => Ecriture::VALIDEE, 'message' => null,
                'total_debit' => (int) $lignes->sum('debit'), 'total_credit' => (int) $lignes->sum('credit'),
                'validee_par' => $userId, 'validee_le' => now(),
            ])->save();
            $this->audit->noter('ecriture_validee', 'ecriture', $ecriture->id, $ecriture->numero, $userId);

            return $ecriture;
        });
    }

    /** @return array{validees: int, echecs: array<int, string>} les échecs (id => raison) n'empêchent pas les autres validations */
    public function validerEnMasse(array $ids, ?int $userId): array
    {
        $validees = 0;
        $echecs = [];
        foreach (Ecriture::whereIn('id', $ids)->where('statut', Ecriture::BROUILLON)->orderBy('date_ecriture')->orderBy('id')->get() as $ecriture) {
            try {
                $this->valider($ecriture, $userId);
                $validees++;
            } catch (ComptaException $e) {
                $echecs[$ecriture->id] = $e->getMessage();
            }
        }

        return compact('validees', 'echecs');
    }

    /** Annule une écriture validée par une écriture inverse (mêmes comptes et tiers, débits et crédits échangés). */
    public function extourner(Ecriture $origine, ?CarbonInterface $date, ?int $userId, ?string $motif = null): Ecriture
    {
        return DB::transaction(function () use ($origine, $date, $userId, $motif) {
            $origine = Ecriture::whereKey($origine->id)->lockForUpdate()->firstOrFail();
            if (! $origine->estValidee()) {
                throw new ComptaException('Seule une écriture validée peut être extournée (un brouillon se modifie ou se supprime).');
            }
            if ($origine->extourne_de_id !== null) {
                throw new ComptaException('Une écriture d’extourne ne peut pas être extournée à son tour.');
            }
            if ($origine->nature === Ecriture::CLOTURE) {
                throw new ComptaException('L’écriture de clôture ne s’extourne pas.');
            }
            if (Ecriture::where('extourne_de_id', $origine->id)->exists()) {
                throw new ComptaException('Cette écriture a déjà été extournée.');
            }
            $lignes = Ligne::where('ecriture_id', $origine->id)->get();
            if ($lignes->whereNotNull('lettrage_id')->isNotEmpty()) {
                throw new ComptaException('Cette écriture comporte des lignes lettrées : délettrez-les avant de l’extourner.');
            }

            $extourne = $this->creerBrouillon([
                'journal_id' => $origine->journal_id,
                'date_ecriture' => ($date ?? today())->toDateString(),
                'piece' => $origine->piece,
                'libelle' => 'Extourne de ' . $origine->numero . ' : ' . $origine->libelle . ($motif ? ' (' . $motif . ')' : ''),
                'source_type' => 'compta_ecriture', 'source_id' => $origine->id, 'source_event' => 'extourne',
                'extourne_de_id' => $origine->id,
            ], $lignes->map(fn (Ligne $l) => [
                'compte_id' => $l->compte_id, 'libelle' => $l->libelle, 'debit' => $l->credit, 'credit' => $l->debit,
                'tiers_type' => $l->tiers_type, 'tiers_id' => $l->tiers_id, 'tiers_nom' => $l->tiers_nom,
            ])->all(), $userId);
            $this->audit->noter('ecriture_extournee', 'ecriture', $origine->id, $origine->numero . ' → extourne', $userId);

            return $this->valider($extourne, $userId);
        });
    }

    /** Totaux et équilibre d'un jeu de lignes saisi (entiers) : sert aussi à l'aperçu côté serveur. */
    public static function equilibre(array $lignes): array
    {
        $debit = $credit = 0;
        foreach ($lignes as $l) {
            $debit += (int) ($l['debit'] ?? 0);
            $credit += (int) ($l['credit'] ?? 0);
        }

        return ['debit' => $debit, 'credit' => $credit, 'ecart' => $debit - $credit, 'equilibree' => $debit === $credit && $debit > 0];
    }

    private function controlerValidation($lignes): void
    {
        if ($lignes->count() < 2) {
            throw new ComptaException('Une écriture comporte au moins deux lignes.');
        }
        $debit = (int) $lignes->sum('debit');
        $credit = (int) $lignes->sum('credit');
        if ($debit <= 0 || $debit !== $credit) {
            throw new ComptaException('Écriture déséquilibrée : débit ' . Money::fcfa($debit) . ', crédit ' . Money::fcfa($credit) . ' (écart ' . Money::fcfa($debit - $credit) . ').');
        }
        foreach ($lignes as $ligne) {
            if ($ligne->compte === null) {
                throw new ComptaException($ligne->compte_code_attendu
                    ? 'Le compte ' . $ligne->compte_code_attendu . ' n’existe pas dans le plan comptable : créez-le ou corrigez la correspondance dans les paramètres.'
                    : 'Une ligne n’a pas de compte.');
            }
            if (! $ligne->compte->actif || ! $ligne->compte->imputable) {
                throw new ComptaException('Le compte ' . $ligne->compte->code . ' n’accepte pas d’écriture (' . ($ligne->compte->actif ? 'compte de regroupement' : 'compte désactivé') . ').');
            }
            if ($ligne->compte->estAuxiliaire() && ($ligne->tiers_type !== $ligne->compte->type || ($ligne->tiers_id === null && trim((string) $ligne->tiers_nom) === ''))) {
                throw new ComptaException('Le compte ' . $ligne->compte->code . ' demande un ' . $ligne->compte->type . ' : renseignez le tiers.');
            }
        }
    }

    private function remplir(Ecriture $ecriture, array $entete, array $lignes): void
    {
        $journal = isset($entete['journal_id']) ? Journal::find($entete['journal_id']) : Journal::where('code', $entete['journal'] ?? '')->first();
        if ($journal === null) {
            throw new ComptaException('Journal inconnu.');
        }
        $date = Carbon::parse($entete['date_ecriture'])->startOfDay();
        $ecriture->fill([
            'journal_id' => $journal->id,
            'date_ecriture' => $date,
            'piece' => isset($entete['piece']) && trim((string) $entete['piece']) !== '' ? mb_substr(trim($entete['piece']), 0, 80) : null,
            'libelle' => mb_substr(trim((string) ($entete['libelle'] ?? '')), 0, 255),
            'nature' => $entete['nature'] ?? Ecriture::NORMALE,
            'source_type' => $entete['source_type'] ?? null, 'source_id' => $entete['source_id'] ?? null, 'source_event' => $entete['source_event'] ?? null,
            'extourne_de_id' => $entete['extourne_de_id'] ?? null,
            'message' => $entete['message'] ?? null,
            'statut' => Ecriture::BROUILLON,
        ]);
        if ($ecriture->libelle === '') {
            throw new ComptaException('Indiquez le libellé de l’écriture.');
        }
        $totaux = self::equilibre($lignes);
        $ecriture->total_debit = $totaux['debit'];
        $ecriture->total_credit = $totaux['credit'];
        // Exercice et période sont rattachés dès que possible (ils sont revérifiés à la validation).
        $exercice = $this->exercices->pourDate($date);
        $ecriture->exercice_id = $exercice?->id;
        $ecriture->periode_id = $exercice ? $this->exercices->periodePour($exercice, $date)?->id : null;
    }

    /** @param array<int, array<string, mixed>> $lignes */
    private function ecrireLignes(Ecriture $ecriture, array $lignes): void
    {
        $comptes = $this->comptes($lignes);
        $tiers = $this->tiers($lignes);
        $lots = [];
        $position = 0;
        foreach ($lignes as $l) {
            $debit = (int) ($l['debit'] ?? 0);
            $credit = (int) ($l['credit'] ?? 0);
            if ($debit < 0 || $credit < 0 || ($debit > 0 && $credit > 0)) {
                throw new ComptaException('Chaque ligne porte soit un débit, soit un crédit, en francs entiers positifs.');
            }
            $compte = isset($l['compte_id']) ? ($comptes['id'][(int) $l['compte_id']] ?? null) : ($comptes['code'][trim((string) ($l['compte'] ?? ''))] ?? null);
            // Le tiers suit le type du compte ; un compte absent du plan (brouillon) garde le tiers demandé.
            $type = $compte === null ? ($l['tiers_type'] ?? null) : ($compte->estAuxiliaire() ? $compte->type : null);
            $tiersId = $type !== null ? (int) ($l['tiers_id'] ?? 0) : 0;
            $nom = $type !== null ? ($tiers[$type][$tiersId] ?? ($l['tiers_nom'] ?? null)) : null;
            $lots[] = [
                'ecriture_id' => $ecriture->id, 'position' => ++$position,
                'compte_id' => $compte?->id, 'compte_code_attendu' => $compte === null ? ($l['compte_code_attendu'] ?? ($l['compte'] ?? null)) : null,
                'tiers_type' => $type, 'tiers_id' => $type !== null && $tiersId > 0 ? $tiersId : null,
                'tiers_cle' => Ligne::cleTiers($type, $tiersId), 'tiers_nom' => $nom !== null ? mb_substr($nom, 0, 190) : null,
                'libelle' => isset($l['libelle']) ? mb_substr((string) $l['libelle'], 0, 255) : null,
                'debit' => $debit, 'credit' => $credit, 'created_at' => now(), 'updated_at' => now(),
            ];
        }
        if ($lots !== []) {
            Ligne::insert($lots);
        }
    }

    /** @return array{id: array<int, Compte>, code: array<string, Compte>} */
    private function comptes(array $lignes): array
    {
        $ids = array_filter(array_map(fn ($l) => isset($l['compte_id']) ? (int) $l['compte_id'] : null, $lignes));
        $codes = array_filter(array_map(fn ($l) => isset($l['compte_id']) ? null : trim((string) ($l['compte'] ?? '')), $lignes));
        $trouves = Compte::whereIn('id', $ids)->orWhereIn('code', $codes)->get();

        return ['id' => $trouves->keyBy('id')->all(), 'code' => $trouves->keyBy('code')->all()];
    }

    /** @return array{client: array<int, string>, fournisseur: array<int, string>} noms des tiers référencés */
    private function tiers(array $lignes): array
    {
        $par = ['client' => [], 'fournisseur' => []];
        foreach ($lignes as $l) {
            if (! empty($l['tiers_id']) && isset($par[$l['tiers_type'] ?? ''])) {
                $par[$l['tiers_type']][] = (int) $l['tiers_id'];
            }
        }
        $noms = ['client' => [], 'fournisseur' => []];
        if ($par['client'] !== []) {
            $noms['client'] = Client::withTrashed()->whereIn('id', $par['client'])->get(['id', 'nom', 'entreprise'])->mapWithKeys(fn ($c) => [$c->id => $c->nom . ($c->entreprise ? ' (' . $c->entreprise . ')' : '')])->all();
        }
        if ($par['fournisseur'] !== []) {
            $noms['fournisseur'] = Fournisseur::whereIn('id', $par['fournisseur'])->pluck('raison_sociale', 'id')->all();
        }

        return $noms;
    }
}
