<?php

namespace App\Services\Compta;

use App\Exceptions\Compta\ComptaException;
use App\Models\Compta\Compte;
use App\Models\Compta\Ecriture;
use App\Models\Compta\Ligne;
use App\Models\Compta\Lettrage;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Lettrage des comptes de tiers : on associe d'une même lettre des lignes d'un même compte et d'un même tiers dont les
 * débits égalent les crédits (une facture et ses règlements). Seules les lignes d'écritures VALIDÉES sont lettrables.
 * Le lettrage ne modifie aucun montant : c'est la seule information qui reste modifiable sur une écriture validée.
 */
class LetteringService
{
    public function __construct(private ComptaAudit $audit, private ExerciceService $exercices)
    {
    }

    /** @return Collection<int, Ligne> lignes non lettrées du compte (et du tiers), écritures validées, avec leur écriture */
    public function lignesOuvertes(Compte $compte, ?string $tiersCle = null): Collection
    {
        return Ligne::query()->join('compta_ecritures AS e', 'e.id', '=', 'compta_lignes.ecriture_id')
            ->where('e.statut', Ecriture::VALIDEE)->where('compta_lignes.compte_id', $compte->id)->whereNull('compta_lignes.lettrage_id')
            ->when($tiersCle, fn ($q) => $q->where('compta_lignes.tiers_cle', $tiersCle))
            ->when($this->exercices->ancrage(), fn ($q, $ancrage) => $q->whereDate('e.date_ecriture', '>=', $ancrage))
            ->orderBy('e.date_ecriture')->orderBy('compta_lignes.id')
            ->select('compta_lignes.*', 'e.date_ecriture', 'e.numero', 'e.piece', 'e.libelle AS ecriture_libelle')
            ->get();
    }

    /** @param array<int, int|string> $ligneIds */
    public function lettrer(array $ligneIds, ?int $userId): Lettrage
    {
        return DB::transaction(function () use ($ligneIds, $userId) {
            $lignes = Ligne::whereIn('id', $ligneIds)->lockForUpdate()->get();
            if ($lignes->count() < 2 || $lignes->count() !== count(array_unique($ligneIds))) {
                throw new ComptaException('Sélectionnez au moins deux lignes à lettrer.');
            }
            if ($lignes->pluck('compte_id')->unique()->count() !== 1 || $lignes->pluck('tiers_cle')->unique()->count() !== 1) {
                throw new ComptaException('Les lignes à lettrer doivent appartenir au même compte et au même tiers.');
            }
            $compte = Compte::findOrFail($lignes->first()->compte_id);
            if (! $compte->lettrable) {
                throw new ComptaException('Le compte ' . $compte->code . ' n’est pas lettrable.');
            }
            if ($lignes->whereNotNull('lettrage_id')->isNotEmpty()) {
                throw new ComptaException('Une des lignes est déjà lettrée.');
            }
            if (Ecriture::whereIn('id', $lignes->pluck('ecriture_id'))->where('statut', '!=', Ecriture::VALIDEE)->exists()) {
                throw new ComptaException('Seules les lignes d’écritures validées se lettrent.');
            }
            $debit = (int) $lignes->sum('debit');
            $credit = (int) $lignes->sum('credit');
            if ($debit !== $credit || $debit === 0) {
                throw new ComptaException('Le lettrage exige un total des débits égal au total des crédits (écart de ' . abs($debit - $credit) . ' FCFA).');
            }

            $tiersCle = (string) $lignes->first()->tiers_cle;
            $lettrage = Lettrage::create([
                'compte_id' => $compte->id, 'tiers_cle' => $tiersCle, 'created_by' => $userId,
                'lettre' => self::lettre(Lettrage::where('compte_id', $compte->id)->where('tiers_cle', $tiersCle)->count()),
            ]);
            Ligne::whereIn('id', $lignes->pluck('id'))->update(['lettrage_id' => $lettrage->id, 'updated_at' => now()]);
            $this->audit->noter('lettrage', 'compte', $compte->id, $compte->code . ' ' . $tiersCle . ' : ' . $lettrage->lettre, $userId);

            return $lettrage;
        });
    }

    public function delettrer(Lettrage $lettrage, ?int $userId): void
    {
        DB::transaction(function () use ($lettrage, $userId) {
            Ligne::where('lettrage_id', $lettrage->id)->update(['lettrage_id' => null, 'updated_at' => now()]);
            $this->audit->noter('delettrage', 'compte', $lettrage->compte_id, $lettrage->tiers_cle . ' : ' . $lettrage->lettre, $userId);
            $lettrage->delete();
        });
    }

    /**
     * Propositions automatiques de lettrage pour un compte (et un tiers) : une facture et ses règlements dont les montants
     * s'équilibrent exactement ; la référence de la pièce citée dans le libellé départage les cas ambigus.
     *
     * @return array<int, array{tiers_cle: string, tiers_nom: ?string, lignes: array<int, int>, montant: int, raison: string}>
     */
    public function propositions(Compte $compte, ?string $tiersCle = null): array
    {
        $propositions = [];
        foreach ($this->lignesOuvertes($compte, $tiersCle)->groupBy('tiers_cle') as $cle => $lignes) {
            $debits = $lignes->where('debit', '>', 0)->values();
            $credits = $lignes->where('credit', '>', 0)->values();
            $utilises = [];
            foreach ($debits as $d) {
                $trouve = $this->combinaison($d, $credits, 'credit', $utilises);
                if ($trouve === null) {
                    continue;
                }
                $propositions[] = $this->proposition((string) $cle, [$d, ...$trouve], (int) $d->debit, $this->raison($d, $trouve));
                foreach ($trouve as $c) {
                    $utilises[$c->id] = true;
                }
                $utilises['d' . $d->id] = true;
            }
            // Un règlement couvrant plusieurs factures : un crédit contre plusieurs débits restants.
            foreach ($credits as $c) {
                if (isset($utilises[$c->id])) {
                    continue;
                }
                $restants = $debits->reject(fn ($d) => isset($utilises['d' . $d->id]))->values();
                $trouve = $this->combinaison($c, $restants, 'debit', $utilises, true);
                if ($trouve !== null) {
                    $propositions[] = $this->proposition((string) $cle, [$c, ...$trouve], (int) $c->credit, 'Un règlement couvre plusieurs factures.');
                    $utilises[$c->id] = true;
                    foreach ($trouve as $d) {
                        $utilises['d' . $d->id] = true;
                    }
                }
            }
        }

        return $propositions;
    }

    /** @return array<int, Ligne>|null lignes du côté opposé dont le total égale la ligne donnée (au plus 4) */
    private function combinaison(Ligne $ligne, Collection $candidats, string $champ, array $utilises, bool $debitsRestants = false): ?array
    {
        $cible = (int) ($champ === 'credit' ? $ligne->debit : $ligne->credit);
        $libres = $candidats->reject(fn ($l) => isset($utilises[$debitsRestants ? 'd' . $l->id : $l->id]))->values();

        // 1) une seule ligne du même montant, de préférence celle qui cite la même référence
        $memeMontant = $libres->filter(fn ($l) => (int) $l->{$champ} === $cible);
        if ($memeMontant->isNotEmpty()) {
            return [$memeMontant->sortByDesc(fn ($l) => $this->citeReference($ligne, $l))->first()];
        }
        // 2) plusieurs lignes (acomptes) dont la somme égale le montant
        $pool = $libres->filter(fn ($l) => (int) $l->{$champ} < $cible)->take(12)->values();

        return $this->sousEnsemble($pool->all(), $champ, $cible, 4);
    }

    /** @param array<int, Ligne> $pool */
    private function sousEnsemble(array $pool, string $champ, int $cible, int $max, int $depart = 0): ?array
    {
        for ($i = $depart; $i < count($pool); $i++) {
            $reste = $cible - (int) $pool[$i]->{$champ};
            if ($reste === 0) {
                return [$pool[$i]];
            }
            if ($reste > 0 && $max > 1 && ($suite = $this->sousEnsemble($pool, $champ, $reste, $max - 1, $i + 1)) !== null) {
                return [$pool[$i], ...$suite];
            }
        }

        return null;
    }

    private function citeReference(Ligne $a, Ligne $b): int
    {
        $piece = trim((string) ($a->piece ?? ''));
        $texte = ($b->piece ?? '') . ' ' . ($b->ecriture_libelle ?? '') . ' ' . ($b->libelle ?? '');

        return $piece !== '' && str_contains($texte, $piece) ? 1 : 0;
    }

    private function raison(Ligne $ligne, array $trouve): string
    {
        return count($trouve) === 1
            ? ($this->citeReference($ligne, $trouve[0]) ? 'Même montant et même référence de pièce.' : 'Même montant.')
            : 'Plusieurs règlements dont la somme égale la facture.';
    }

    private function proposition(string $tiersCle, array $lignes, int $montant, string $raison): array
    {
        return ['tiers_cle' => $tiersCle, 'tiers_nom' => $lignes[0]->tiers_nom, 'lignes' => array_map(fn ($l) => $l->id, $lignes), 'montant' => $montant, 'raison' => $raison];
    }

    /** A, B, … Z, AA, AB, … */
    public static function lettre(int $rang): string
    {
        $lettre = '';
        $n = $rang + 1;
        while ($n > 0) {
            $n--;
            $lettre = chr(65 + $n % 26) . $lettre;
            $n = intdiv($n, 26);
        }

        return $lettre;
    }
}
