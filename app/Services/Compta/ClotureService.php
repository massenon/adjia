<?php

namespace App\Services\Compta;

use App\Exceptions\Compta\ComptaException;
use App\Models\Compta\Ecriture;
use App\Models\Compta\Exercice;
use App\Models\Compta\Periode;
use App\Services\Stock\ValuationService;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Clôture d'un exercice et à-nouveaux de l'exercice suivant.
 *
 * Clôture : contrôles préalables (aucun brouillon, écritures équilibrées), écriture de détermination du résultat (les
 * comptes de gestion des classes 6, 7 et 8 sont soldés au profit de 131 « Résultat net : bénéfice » ou de 139 « Résultat net :
 * perte », comptes présents dans le plan fourni), verrouillage des périodes et passage de l'exercice en « clôturé ».
 * À-nouveaux : les soldes des comptes de bilan (classes 1 à 5, par tiers pour les comptes clients et fournisseurs) sont
 * reportés au 1er jour de l'exercice suivant dans le journal AN. L'affectation du résultat (131 ou 139 vers le report à
 * nouveau ou les réserves) reste une décision de l'assemblée, à saisir en opération diverse.
 */
class ClotureService
{
    public function __construct(
        private JournalEntryService $ecritures,
        private PostingService $postage,
        private AccountMapping $mapping,
        private ComptaAudit $audit,
        private ValuationService $valorisation,
        private ExerciceService $exercices,
    ) {
    }

    /** Ouvre l'exercice et, si l'exercice précédent est clôturé et contigu, y reporte les soldes de bilan (à-nouveaux). */
    public function ouvrir(CarbonInterface $debut, CarbonInterface $fin, ?string $libelle, ?int $userId): Exercice
    {
        return DB::transaction(function () use ($debut, $fin, $libelle, $userId) {
            $nouveau = $this->exercices->ouvrir($debut, $fin, $libelle, $userId);
            $precedent = Exercice::where('statut', Exercice::CLOTURE)->whereDate('date_fin', $nouveau->date_debut->copy()->subDay()->toDateString())->first();
            if ($precedent !== null) {
                $this->genererANouveaux($nouveau, $precedent, $userId);
            }

            return $nouveau;
        });
    }

    /** @return array<int, array{niveau: string, message: string}> niveau : erreur (bloquant), avertissement ou info */
    public function controles(Exercice $exercice): array
    {
        $controles = [];
        $brouillons = Ecriture::where('statut', Ecriture::BROUILLON)->whereBetween('date_ecriture', [$exercice->date_debut->toDateString(), $exercice->date_fin->toDateString()])->count();
        $controles[] = $brouillons > 0
            ? ['niveau' => 'erreur', 'message' => $brouillons . ' écriture(s) en brouillon dans l’exercice : validez-les ou supprimez-les avant la clôture.']
            : ['niveau' => 'ok', 'message' => 'Aucune écriture en brouillon.'];

        $totaux = $this->totaux($exercice);
        $controles[] = $totaux['debit'] !== $totaux['credit']
            ? ['niveau' => 'erreur', 'message' => 'Les écritures de l’exercice ne s’équilibrent pas (écart de ' . abs($totaux['debit'] - $totaux['credit']) . ' FCFA).']
            : ['niveau' => 'ok', 'message' => 'Total des débits égal au total des crédits.'];

        $controles[] = Ecriture::where('exercice_id', $exercice->id)->where('nature', Ecriture::CLOTURE)->exists()
            ? ['niveau' => 'erreur', 'message' => 'Une écriture de clôture existe déjà pour cet exercice.']
            : ['niveau' => 'ok', 'message' => 'Aucune écriture de clôture n’a encore été générée.'];

        foreach (['resultat.benefice', 'resultat.perte'] as $cle) {
            if ($this->mapping->compte($cle) === null) {
                $controles[] = ['niveau' => 'erreur', 'message' => 'Le compte de résultat (' . ($this->mapping->code($cle) ?? 'non configuré') . ') est absent du plan : corrigez-le dans Paramètres.'];
            }
        }

        $libres = Periode::where('exercice_id', $exercice->id)->where('verrouillee', false)->count();
        $controles[] = ['niveau' => 'info', 'message' => $libres . ' période(s) seront verrouillées automatiquement à la clôture.'];

        $stockModule = $this->valorisation->valeurTotale();
        $stockComptable = $this->soldeComptes($exercice, ['31', '32', '33', '34', '35', '36', '37', '38']);
        if ($stockModule !== $stockComptable) {
            $controles[] = ['niveau' => 'avertissement', 'message' => 'Stocks : le module Stock valorise ' . $stockModule . ' FCFA, la comptabilité (comptes 31 à 38) ' . $stockComptable . ' FCFA. Les sorties de stock ne sont pas comptabilisées automatiquement : passez, si besoin, une écriture de variation des stocks (comptes 603x) avec votre comptable.'];
        }

        return $controles;
    }

    public function peutCloturer(Exercice $exercice): bool
    {
        return $exercice->estOuvert() && collect($this->controles($exercice))->doesntContain('niveau', 'erreur');
    }

    public function cloturer(Exercice $exercice, ?int $userId): Exercice
    {
        return DB::transaction(function () use ($exercice, $userId) {
            $exercice = Exercice::whereKey($exercice->id)->lockForUpdate()->firstOrFail();
            if (! $exercice->estOuvert()) {
                throw new ComptaException('Cet exercice est déjà clôturé.');
            }
            foreach ($this->controles($exercice) as $controle) {
                if ($controle['niveau'] === 'erreur') {
                    throw new ComptaException($controle['message']);
                }
            }

            $resultat = $this->genererEcritureResultat($exercice, $userId);
            Periode::where('exercice_id', $exercice->id)->where('verrouillee', false)->update(['verrouillee' => true, 'verrouillee_le' => now(), 'verrouillee_par' => $userId]);
            $exercice->forceFill(['statut' => Exercice::CLOTURE, 'cle_ouvert' => null, 'resultat' => $resultat, 'cloture_le' => now(), 'cloture_par' => $userId])->save();
            $this->audit->noter('exercice_cloture', 'exercice', $exercice->id, $exercice->libelle . ' : résultat ' . $resultat . ' FCFA', $userId);

            return $exercice;
        });
    }

    /**
     * Reporte les soldes de bilan de l'exercice clôturé au premier jour du nouvel exercice (journal AN). Idempotent.
     */
    public function genererANouveaux(Exercice $nouveau, Exercice $precedent, ?int $userId): ?Ecriture
    {
        if ($precedent->estOuvert()) {
            throw new ComptaException('Clôturez l’exercice ' . $precedent->libelle . ' avant de générer les à-nouveaux.');
        }
        $soldes = DB::table('compta_lignes AS l')->join('compta_ecritures AS e', 'e.id', '=', 'l.ecriture_id')->join('compta_comptes AS c', 'c.id', '=', 'l.compte_id')
            ->where('e.statut', Ecriture::VALIDEE)->where('e.exercice_id', $precedent->id)->whereBetween('c.classe', [1, 5])
            ->groupBy('l.compte_id', 'c.code', 'l.tiers_type', 'l.tiers_id', 'l.tiers_cle')->orderBy('c.code')
            ->selectRaw('l.compte_id, c.code, l.tiers_type, l.tiers_id, MAX(l.tiers_nom) AS tiers_nom, SUM(l.debit) - SUM(l.credit) AS solde')
            ->havingRaw('SUM(l.debit) - SUM(l.credit) <> 0')->get();

        $modele = new Posters\EcritureAPoster('AN', $nouveau->date_debut, null, 'À-nouveaux ' . $nouveau->libelle . ' (reprise de ' . $precedent->libelle . ')', 'compta_exercice', $nouveau->id, 'a_nouveaux', Ecriture::A_NOUVEAU);
        foreach ($soldes as $s) {
            $modele->lignes[] = [
                'compte_id' => (int) $s->compte_id, 'libelle' => 'À-nouveau ' . $s->code, 'debit' => max((int) $s->solde, 0), 'credit' => max(-(int) $s->solde, 0),
                'tiers_type' => $s->tiers_type, 'tiers_id' => $s->tiers_id, 'tiers_nom' => $s->tiers_nom,
            ];
        }
        if ($modele->lignes === []) {
            $nouveau->forceFill(['a_nouveaux_generes' => true])->save();

            return null;
        }
        $ecriture = $this->postage->poster($modele, $userId);
        if ($ecriture->estValidee()) {
            $nouveau->forceFill(['a_nouveaux_generes' => true])->save();
            $this->audit->noter('a_nouveaux', 'exercice', $nouveau->id, count($modele->lignes) . ' ligne(s) reportée(s)', $userId);
        }

        return $ecriture;
    }

    /** Écriture de détermination du résultat ; renvoie le résultat net (bénéfice > 0, perte < 0). */
    private function genererEcritureResultat(Exercice $exercice, ?int $userId): int
    {
        $comptes = DB::table('compta_lignes AS l')->join('compta_ecritures AS e', 'e.id', '=', 'l.ecriture_id')->join('compta_comptes AS c', 'c.id', '=', 'l.compte_id')
            ->where('e.statut', Ecriture::VALIDEE)->where('e.exercice_id', $exercice->id)->whereBetween('c.classe', [6, 8])
            ->groupBy('l.compte_id', 'c.code')->orderBy('c.code')
            ->selectRaw('l.compte_id, c.code, SUM(l.debit) - SUM(l.credit) AS solde')->havingRaw('SUM(l.debit) - SUM(l.credit) <> 0')->get();
        if ($comptes->isEmpty()) {
            return 0;
        }

        $resultat = -(int) $comptes->sum('solde'); // produits (crédit) − charges (débit)
        $lignes = [];
        foreach ($comptes as $c) {
            $lignes[] = ['compte_id' => (int) $c->compte_id, 'libelle' => 'Solde du compte ' . $c->code, 'debit' => max(-(int) $c->solde, 0), 'credit' => max((int) $c->solde, 0)];
        }
        $cleResultat = $resultat >= 0 ? 'resultat.benefice' : 'resultat.perte';
        $compteResultat = $this->mapping->compte($cleResultat) ?? throw new ComptaException('Le compte de résultat est absent du plan comptable.');
        $lignes[] = ['compte_id' => $compteResultat->id, 'libelle' => $resultat >= 0 ? 'Bénéfice de l’exercice' : 'Perte de l’exercice', 'debit' => max(-$resultat, 0), 'credit' => max($resultat, 0)];

        $ecriture = $this->ecritures->creerBrouillon([
            'journal' => 'OD', 'date_ecriture' => $exercice->date_fin, 'libelle' => 'Détermination du résultat de ' . $exercice->libelle, 'nature' => Ecriture::CLOTURE,
            'source_type' => 'compta_exercice', 'source_id' => $exercice->id, 'source_event' => 'cloture',
        ], $lignes, $userId);
        $this->ecritures->valider($ecriture, $userId);

        return $resultat;
    }

    /** @return array{debit: int, credit: int} */
    private function totaux(Exercice $exercice): array
    {
        $t = DB::table('compta_lignes AS l')->join('compta_ecritures AS e', 'e.id', '=', 'l.ecriture_id')->where('e.statut', Ecriture::VALIDEE)->where('e.exercice_id', $exercice->id)
            ->selectRaw('COALESCE(SUM(l.debit), 0) AS d, COALESCE(SUM(l.credit), 0) AS c')->first();

        return ['debit' => (int) $t->d, 'credit' => (int) $t->c];
    }

    /** @param array<int, string> $prefixes */
    private function soldeComptes(Exercice $exercice, array $prefixes): int
    {
        $q = DB::table('compta_lignes AS l')->join('compta_ecritures AS e', 'e.id', '=', 'l.ecriture_id')->join('compta_comptes AS c', 'c.id', '=', 'l.compte_id')
            ->where('e.statut', Ecriture::VALIDEE)->where('e.exercice_id', $exercice->id)
            ->where(fn ($w) => collect($prefixes)->each(fn ($p) => $w->orWhere('c.code', 'like', $p . '%')));

        return (int) $q->selectRaw('COALESCE(SUM(l.debit - l.credit), 0) AS s')->value('s');
    }
}
