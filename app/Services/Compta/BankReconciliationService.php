<?php

namespace App\Services\Compta;

use App\Exceptions\Compta\ComptaException;
use App\Models\Compta\Compte;
use App\Models\Compta\Ecriture;
use App\Models\Compta\Ligne;
use App\Models\Compta\Rapprochement;
use App\Models\Compta\ReleveLigne;
use App\Support\Crm\Csv;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Rapprochement bancaire SIMPLE : import d'un relevé CSV (modèle téléchargeable), pointage manuel des lignes du compte
 * de trésorerie, écart = solde du relevé − solde des lignes pointées. Un rapprochement n'est validé que si l'écart est nul.
 */
class BankReconciliationService
{
    public const MODELE_ENTETES = ['Date', 'Libellé', 'Débit', 'Crédit', 'Référence'];

    public function __construct(private ComptaAudit $audit)
    {
    }

    public function creer(Compte $compte, string $dateReleve, int $soldeReleve, ?string $notes, ?int $userId): Rapprochement
    {
        if ($compte->classe !== 5 || ! $compte->imputable) {
            throw new ComptaException('Le rapprochement se fait sur un compte de trésorerie (classe 5).');
        }
        $r = Rapprochement::create(['compte_id' => $compte->id, 'date_releve' => $dateReleve, 'solde_releve' => $soldeReleve, 'notes' => $notes, 'created_by' => $userId]);
        $this->audit->noter('rapprochement_cree', 'rapprochement', $r->id, $compte->code . ' au ' . $dateReleve, $userId);

        return $r;
    }

    /** Modèle de relevé à télécharger : colonnes Date;Libellé;Débit;Crédit;Référence (débit = sortie d'argent, crédit = entrée). */
    public function modeleCsv(): string
    {
        return "\xEF\xBB\xBF" . implode(';', self::MODELE_ENTETES) . "\r\n" . '15/01/2026;Virement client;;118000;VIR-001' . "\r\n" . '20/01/2026;Frais de tenue de compte;2500;;' . "\r\n";
    }

    /**
     * Importe un relevé CSV (séparateur « ; », dates JJ/MM/AAAA ou AAAA-MM-JJ, montants entiers en FCFA). Les lignes
     * invalides sont signalées sans bloquer les autres.
     *
     * @return array{importees: int, erreurs: array<int, string>}
     */
    public function importer(Rapprochement $rapprochement, string $chemin, ?int $userId): array
    {
        $this->verifierModifiable($rapprochement);
        if (($f = @fopen($chemin, 'r')) === false) {
            throw new ComptaException('Impossible de lire le fichier.');
        }
        $lignes = [];
        $erreurs = [];
        $n = 0;
        while (($c = fgetcsv($f, 0, ';')) !== false) {
            $n++;
            if ($n === 1) {
                $c[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) ($c[0] ?? ''));
                if (Csv::cle((string) $c[0]) === 'date') {
                    continue;
                }
            }
            if ($c === [null] || count(array_filter($c, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }
            try {
                $date = $this->date((string) ($c[0] ?? ''));
                $debit = $this->montant((string) ($c[2] ?? ''));
                $credit = $this->montant((string) ($c[3] ?? ''));
                if (($debit > 0) === ($credit > 0)) {
                    throw new ComptaException('renseignez un débit OU un crédit');
                }
                $libelle = trim((string) ($c[1] ?? ''));
                if ($libelle === '') {
                    throw new ComptaException('libellé manquant');
                }
                $lignes[] = [
                    'rapprochement_id' => $rapprochement->id, 'date_operation' => $date, 'libelle' => mb_substr($libelle, 0, 255), 'montant' => $credit - $debit,
                    'reference' => ($ref = trim((string) ($c[4] ?? ''))) !== '' ? mb_substr($ref, 0, 120) : null, 'created_at' => now(), 'updated_at' => now(),
                ];
            } catch (ComptaException $e) {
                $erreurs[] = 'Ligne ' . $n . ' : ' . $e->getMessage() . '.';
            }
        }
        fclose($f);
        if ($lignes !== []) {
            ReleveLigne::insert($lignes);
        }
        $this->audit->noter('releve_importe', 'rapprochement', $rapprochement->id, count($lignes) . ' ligne(s)', $userId);

        return ['importees' => count($lignes), 'erreurs' => array_slice($erreurs, 0, 20)];
    }

    /** @param array<int, int|string> $ligneIds lignes du compte (écritures validées) à pointer */
    public function pointer(Rapprochement $rapprochement, array $ligneIds, ?int $userId): int
    {
        $this->verifierModifiable($rapprochement);

        return DB::transaction(function () use ($rapprochement, $ligneIds, $userId) {
            $lignes = $this->lignesPointables($rapprochement)->whereIn('compta_lignes.id', $ligneIds)->select('compta_lignes.id')->get();
            if ($lignes->count() !== count(array_unique($ligneIds))) {
                throw new ComptaException('Une des lignes ne peut pas être pointée (compte différent, déjà pointée, écriture non validée ou postérieure au relevé).');
            }
            Ligne::whereIn('id', $lignes->pluck('id'))->update(['rapprochement_id' => $rapprochement->id, 'updated_at' => now()]);
            $this->audit->noter('pointage', 'rapprochement', $rapprochement->id, $lignes->count() . ' ligne(s)', $userId);

            return $lignes->count();
        });
    }

    public function depointer(Rapprochement $rapprochement, array $ligneIds, ?int $userId): int
    {
        $this->verifierModifiable($rapprochement);

        return DB::transaction(function () use ($rapprochement, $ligneIds) {
            ReleveLigne::where('rapprochement_id', $rapprochement->id)->whereIn('ligne_id', $ligneIds)->update(['ligne_id' => null]);

            return Ligne::where('rapprochement_id', $rapprochement->id)->whereIn('id', $ligneIds)->update(['rapprochement_id' => null, 'updated_at' => now()]);
        });
    }

    /**
     * Pointe automatiquement les lignes de relevé dont une écriture non pointée a exactement le même montant (la référence
     * citée ou la date la plus proche départagent). Retourne le nombre de lignes rapprochées.
     */
    public function proposerEtPointer(Rapprochement $rapprochement, ?int $userId): int
    {
        $this->verifierModifiable($rapprochement);
        $candidates = $this->lignesPointables($rapprochement)->select('compta_lignes.*', 'e.date_ecriture', 'e.piece', 'e.libelle AS ecriture_libelle')->get();
        $pris = [];
        $n = 0;
        DB::transaction(function () use ($rapprochement, $candidates, &$pris, &$n) {
            foreach ($rapprochement->releves()->whereNull('ligne_id')->get() as $releve) {
                $match = $candidates->filter(fn ($l) => ! isset($pris[$l->id]) && (int) $l->debit - (int) $l->credit === (int) $releve->montant)
                    ->sortBy(fn ($l) => [$this->citeReference($releve, $l) ? 0 : 1, abs(Carbon::parse($l->date_ecriture)->diffInDays($releve->date_operation, false))])->first();
                if ($match !== null) {
                    $pris[$match->id] = true;
                    Ligne::whereKey($match->id)->update(['rapprochement_id' => $rapprochement->id, 'updated_at' => now()]);
                    $releve->update(['ligne_id' => $match->id]);
                    $n++;
                }
            }
        });
        $this->audit->noter('pointage_auto', 'rapprochement', $rapprochement->id, $n . ' ligne(s)', $userId);

        return $n;
    }

    /**
     * @return array{solde_comptable: int, pointees: int, non_pointees: int, solde_releve: int, ecart: int, lignes_non_pointees: Collection}
     */
    public function situation(Rapprochement $rapprochement): array
    {
        $jusquAu = $rapprochement->date_releve->toDateString();
        $base = fn () => DB::table('compta_lignes AS l')->join('compta_ecritures AS e', 'e.id', '=', 'l.ecriture_id')
            ->where('e.statut', Ecriture::VALIDEE)->where('l.compte_id', $rapprochement->compte_id)->whereDate('e.date_ecriture', '<=', $jusquAu);
        $comptable = (int) $base()->selectRaw('COALESCE(SUM(l.debit - l.credit), 0) AS s')->value('s');
        $pointees = (int) $base()->whereNotNull('l.rapprochement_id')->selectRaw('COALESCE(SUM(l.debit - l.credit), 0) AS s')->value('s');

        return [
            'solde_comptable' => $comptable, 'pointees' => $pointees, 'non_pointees' => $comptable - $pointees,
            'solde_releve' => (int) $rapprochement->solde_releve, 'ecart' => (int) $rapprochement->solde_releve - $pointees,
            'lignes_non_pointees' => $this->lignesPointables($rapprochement)->select('compta_lignes.*', 'e.date_ecriture', 'e.numero', 'e.libelle AS ecriture_libelle')->get(),
        ];
    }

    public function valider(Rapprochement $rapprochement, ?int $userId): Rapprochement
    {
        $this->verifierModifiable($rapprochement);
        $situation = $this->situation($rapprochement);
        if ($situation['ecart'] !== 0) {
            throw new ComptaException('L’écart n’est pas nul (' . $situation['ecart'] . ' FCFA) : pointez les lignes manquantes ou corrigez la comptabilité avant de valider.');
        }
        $rapprochement->forceFill(['statut' => Rapprochement::VALIDE, 'valide_le' => now()])->save();
        $this->audit->noter('rapprochement_valide', 'rapprochement', $rapprochement->id, $rapprochement->compte->code, $userId);

        return $rapprochement;
    }

    private function verifierModifiable(Rapprochement $r): void
    {
        if ($r->estValide()) {
            throw new ComptaException('Ce rapprochement est validé : il ne peut plus être modifié.');
        }
    }

    /** Lignes du compte, d'écritures validées, antérieures au relevé et pointées nulle part. */
    private function lignesPointables(Rapprochement $r)
    {
        return Ligne::query()->join('compta_ecritures AS e', 'e.id', '=', 'compta_lignes.ecriture_id')
            ->where('e.statut', Ecriture::VALIDEE)->where('compta_lignes.compte_id', $r->compte_id)->whereNull('compta_lignes.rapprochement_id')
            ->whereDate('e.date_ecriture', '<=', $r->date_releve->toDateString())->orderBy('e.date_ecriture')->orderBy('compta_lignes.id');
    }

    private function citeReference(ReleveLigne $releve, Ligne $ligne): bool
    {
        $ref = trim((string) $releve->reference);

        return $ref !== '' && str_contains(($ligne->piece ?? '') . ' ' . ($ligne->ecriture_libelle ?? ''), $ref);
    }

    private function date(string $texte): string
    {
        $texte = trim($texte);
        foreach (['d/m/Y', 'Y-m-d', 'd-m-Y'] as $format) {
            try {
                $d = Carbon::createFromFormat('!' . $format, $texte);
            } catch (\Throwable) {
                continue;
            }
            if ($d !== false && $d->format($format) === $texte) {
                return $d->toDateString();
            }
        }

        throw new ComptaException('date « ' . $texte . ' » illisible (JJ/MM/AAAA)');
    }

    private function montant(string $texte): int
    {
        $texte = trim(str_replace(["\u{00A0}", "\u{202F}", ' '], '', $texte));
        if ($texte === '') {
            return 0;
        }
        if (! preg_match('/^\d{1,13}$/', $texte)) {
            throw new ComptaException('montant « ' . $texte . ' » invalide (entier de FCFA, sans décimales ni séparateur)');
        }

        return (int) $texte;
    }
}
