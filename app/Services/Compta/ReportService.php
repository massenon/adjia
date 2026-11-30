<?php

namespace App\Services\Compta;

use App\Exceptions\Compta\ComptaException;
use App\Models\Compta\Compte;
use App\Models\Compta\Ecriture;
use App\Models\Compta\Exercice;
use App\Models\Compta\Journal;
use App\Support\Facturation\ProForma;
use Carbon\Carbon;
use Illuminate\Database\Query\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

/**
 * États de gestion PRÉLIMINAIRES calculés côté serveur, en entiers FCFA, uniquement à partir des lignes d'écritures
 * VALIDÉES (aucun float). Ce ne sont PAS les états financiers légaux SYSCOHADA (bilan, compte de résultat, TAFIRE, notes
 * annexes) : ils doivent être validés par un expert-comptable.
 *
 * Chaque état renvoie un « tableau » uniforme : titre, sous_titre, colonnes [cle, libelle, type texte|date|montant],
 * lignes (clés = colonnes, plus _style : normal|titre|total), totaux, resume et, pour les longs états, pagination.
 */
class ReportService
{
    public const MENTION = 'État de gestion préliminaire, non certifié : à valider par un expert-comptable. Il ne remplace pas les états financiers SYSCOHADA ni les déclarations fiscales. ' . ProForma::BANDEAU_COMPTA;

    public const TYPES = [
        'journal' => 'Journal', 'grand-livre' => 'Grand livre', 'balance' => 'Balance générale', 'balance-clients' => 'Balance auxiliaire clients',
        'balance-fournisseurs' => 'Balance auxiliaire fournisseurs', 'agee-clients' => 'Balance âgée clients', 'agee-fournisseurs' => 'Balance âgée fournisseurs',
        'resultat' => 'Compte de résultat simplifié', 'bilan' => 'Bilan simplifié', 'tva' => 'Déclaration de TVA', 'tresorerie' => 'Livre de caisse et de banque',
    ];

    public function __construct(private ExerciceService $exercices)
    {
    }

    /** @return array{exercice: ?Exercice, du: Carbon, au: Carbon} */
    public function perimetre(array $filtres): array
    {
        $exercice = ! empty($filtres['exercice_id']) ? Exercice::find($filtres['exercice_id']) : null;
        $exercice ??= $this->exercices->ouvert() ?? Exercice::orderByDesc('date_debut')->first();
        $du = $this->date($filtres['du'] ?? null) ?? $exercice?->date_debut->copy() ?? today()->startOfYear();
        // Par défaut : jusqu'à la fin de l'exercice, ou jusqu'à aujourd'hui si l'exercice n'est pas terminé (état « à ce jour »).
        $au = $this->date($filtres['au'] ?? null) ?? ($exercice ? ($exercice->date_fin->gt(today()) && $exercice->date_debut->lte(today()) ? today() : $exercice->date_fin->copy()) : today());
        if ($au->lt($du)) {
            throw new ComptaException('La date de fin précède la date de début.');
        }

        return ['exercice' => $exercice, 'du' => $du, 'au' => $au];
    }

    public function generer(string $type, array $filtres, bool $paginer = false): array
    {
        $p = $this->perimetre($filtres);

        return match ($type) {
            'journal' => $this->journal($p, $filtres, $paginer),
            'grand-livre', 'tresorerie' => $this->grandLivre($p, $filtres, $paginer, $type === 'tresorerie'),
            'balance' => $this->balance($p, $filtres),
            'balance-clients' => $this->balanceAuxiliaire($p, Compte::CLIENT),
            'balance-fournisseurs' => $this->balanceAuxiliaire($p, Compte::FOURNISSEUR),
            'agee-clients' => $this->balanceAgee($p, Compte::CLIENT),
            'agee-fournisseurs' => $this->balanceAgee($p, Compte::FOURNISSEUR),
            'resultat' => $this->resultat($p),
            'bilan' => $this->bilan($p),
            'tva' => $this->tva($p),
            default => throw new ComptaException('État inconnu.'),
        };
    }

    // ---------------------------------------------------------------- journal

    public function journal(array $p, array $filtres, bool $paginer): array
    {
        $statut = ($filtres['statut'] ?? 'validee') === 'tous' ? null : Ecriture::VALIDEE;
        $requete = fn () => DB::table('compta_lignes AS l')->join('compta_ecritures AS e', 'e.id', '=', 'l.ecriture_id')->join('compta_journaux AS j', 'j.id', '=', 'e.journal_id')
            ->leftJoin('compta_comptes AS c', 'c.id', '=', 'l.compte_id')
            ->whereBetween('e.date_ecriture', [$p['du']->toDateString(), $p['au']->toDateString()])
            ->when($statut, fn ($q) => $q->where('e.statut', $statut))
            ->when(! empty($filtres['journal_id']), fn ($q) => $q->where('e.journal_id', (int) $filtres['journal_id']));
        $totaux = $requete()->selectRaw('COALESCE(SUM(l.debit), 0) AS debit, COALESCE(SUM(l.credit), 0) AS credit')->first();
        $liste = $requete()->orderBy('e.date_ecriture')->orderBy('e.id')->orderBy('l.position')
            ->select('e.date_ecriture AS date', 'j.code AS journal', 'e.numero', 'e.piece', 'c.code AS compte', 'c.libelle AS compte_libelle', 'l.tiers_nom AS tiers', 'l.libelle', 'l.debit', 'l.credit');
        [$lignes, $pagination] = $this->resultats($liste, $paginer);

        $journal = ! empty($filtres['journal_id']) ? Journal::find($filtres['journal_id']) : null;

        return $this->tableau('Journal' . ($journal ? ' ' . $journal->code . ' - ' . $journal->libelle : ' (tous les journaux)'), $p, [
            ['date', 'Date', 'date'], ['journal', 'Journal', 'texte'], ['numero', 'N° d’écriture', 'texte'], ['piece', 'Pièce', 'texte'], ['compte', 'Compte', 'texte'],
            ['compte_libelle', 'Libellé du compte', 'texte'], ['tiers', 'Tiers', 'texte'], ['libelle', 'Libellé', 'texte'], ['debit', 'Débit', 'montant'], ['credit', 'Crédit', 'montant'],
        ], $lignes, ['debit' => (int) $totaux->debit, 'credit' => (int) $totaux->credit], pagination: $pagination);
    }

    // ------------------------------------------------------------ grand livre

    /** Grand livre d'un compte (obligatoire) : report à nouveau, lignes avec soldes cumulés. $tresorerie : livre de caisse et de banque (comptes 5x). */
    public function grandLivre(array $p, array $filtres, bool $paginer, bool $tresorerie = false): array
    {
        $compte = ! empty($filtres['compte_id']) ? Compte::find($filtres['compte_id']) : (! empty($filtres['compte']) ? Compte::where('code', trim($filtres['compte']))->first() : null);
        if ($compte === null || ($tresorerie && $compte->classe !== 5)) {
            return $this->tableau($tresorerie ? 'Livre de caisse et de banque' : 'Grand livre', $p, $this->colonnesGrandLivre(), [], null, resume: [], vide: $tresorerie ? 'Choisissez un compte de caisse, de banque ou de Mobile Money.' : 'Choisissez un compte.');
        }
        $debutExercice = $p['exercice']?->date_debut->toDateString();
        $ouverture = $debutExercice !== null && $debutExercice < $p['du']->toDateString()
            ? (int) $this->lignes()->where('l.compte_id', $compte->id)->whereBetween('e.date_ecriture', [$debutExercice, $p['du']->copy()->subDay()->toDateString()])->selectRaw('COALESCE(SUM(l.debit - l.credit), 0) AS s')->value('s')
            : 0;
        $base = fn () => $this->lignes()->where('l.compte_id', $compte->id)->whereBetween('e.date_ecriture', [$p['du']->toDateString(), $p['au']->toDateString()]);
        $totaux = $base()->selectRaw('COALESCE(SUM(l.debit), 0) AS debit, COALESCE(SUM(l.credit), 0) AS credit')->first();
        $liste = $base()->orderBy('e.date_ecriture')->orderBy('e.id')->orderBy('l.position')
            ->select('e.date_ecriture AS date', 'e.numero', 'e.piece', 'l.libelle', 'l.tiers_nom AS tiers', 'l.debit', 'l.credit');

        $page = max(1, (int) ($filtres['page'] ?? 1));
        $parPage = 50;
        $avant = 0;
        if ($paginer && $page > 1) {
            $avant = (int) DB::query()->fromSub((clone $liste)->limit(($page - 1) * $parPage)->select('l.debit', 'l.credit'), 't')->selectRaw('COALESCE(SUM(debit - credit), 0) AS s')->value('s');
        }
        [$lignes, $pagination] = $this->resultats($liste, $paginer, $parPage);

        $solde = $ouverture + $avant;
        $rows = [];
        if (! $paginer || $page === 1) {
            $rows[] = ['date' => null, 'numero' => null, 'piece' => null, 'libelle' => 'Report à nouveau (solde au début de la période)', 'tiers' => null, 'debit' => null, 'credit' => null, 'solde_debit' => max($ouverture, 0), 'solde_credit' => max(-$ouverture, 0), '_style' => 'titre'];
        } else {
            $rows[] = ['date' => null, 'numero' => null, 'piece' => null, 'libelle' => 'Report de la page précédente', 'tiers' => null, 'debit' => null, 'credit' => null, 'solde_debit' => max($solde, 0), 'solde_credit' => max(-$solde, 0), '_style' => 'titre'];
        }
        foreach ($lignes as $l) {
            $solde += (int) $l['debit'] - (int) $l['credit'];
            $rows[] = $l + ['solde_debit' => max($solde, 0), 'solde_credit' => max(-$solde, 0), '_style' => 'normal'];
        }
        $final = $ouverture + (int) $totaux->debit - (int) $totaux->credit;

        return $this->tableau(($tresorerie ? 'Livre de ' : 'Grand livre du compte ') . $compte->code . ' - ' . $compte->libelle, $p, $this->colonnesGrandLivre(), $rows,
            ['debit' => (int) $totaux->debit, 'credit' => (int) $totaux->credit, 'solde_debit' => max($final, 0), 'solde_credit' => max(-$final, 0)], pagination: $pagination);
    }

    private function colonnesGrandLivre(): array
    {
        return [['date', 'Date', 'date'], ['numero', 'N° d’écriture', 'texte'], ['piece', 'Pièce', 'texte'], ['libelle', 'Libellé', 'texte'], ['tiers', 'Tiers', 'texte'],
            ['debit', 'Débit', 'montant'], ['credit', 'Crédit', 'montant'], ['solde_debit', 'Solde débiteur', 'montant'], ['solde_credit', 'Solde créditeur', 'montant']];
    }

    // ---------------------------------------------------------------- balance

    public function balance(array $p, array $filtres = []): array
    {
        $classe = ! empty($filtres['classe']) ? (int) $filtres['classe'] : null;
        $comptes = $this->lignes()->whereBetween('e.date_ecriture', [$p['du']->toDateString(), $p['au']->toDateString()])->where('e.nature', '!=', Ecriture::CLOTURE)
            ->when($classe, fn ($q) => $q->where('c.classe', $classe))
            ->groupBy('c.code', 'c.libelle')->orderBy('c.code')
            ->selectRaw('c.code, c.libelle, SUM(l.debit) AS debit, SUM(l.credit) AS credit')->get();

        $lignes = [];
        $t = ['debit' => 0, 'credit' => 0, 'solde_debit' => 0, 'solde_credit' => 0];
        foreach ($comptes as $c) {
            $solde = (int) $c->debit - (int) $c->credit;
            $ligne = ['code' => $c->code, 'libelle' => $c->libelle, 'debit' => (int) $c->debit, 'credit' => (int) $c->credit, 'solde_debit' => max($solde, 0), 'solde_credit' => max(-$solde, 0), '_style' => 'normal'];
            $lignes[] = $ligne;
            foreach ($t as $k => $_) {
                $t[$k] += $ligne[$k];
            }
        }

        return $this->tableau('Balance générale' . ($classe ? ' - classe ' . $classe : ''), $p, [['code', 'Compte', 'texte'], ['libelle', 'Libellé', 'texte'], ['debit', 'Mouvements débit', 'montant'], ['credit', 'Mouvements crédit', 'montant'],
            ['solde_debit', 'Solde débiteur', 'montant'], ['solde_credit', 'Solde créditeur', 'montant']], $lignes, $t,
            resume: [['Contrôle : total des débits − total des crédits', $t['debit'] - $t['credit']]]);
    }

    public function balanceAuxiliaire(array $p, string $type): array
    {
        $tiers = $this->lignes()->where('l.tiers_type', $type)->whereBetween('e.date_ecriture', [$p['du']->toDateString(), $p['au']->toDateString()])
            ->groupBy('l.tiers_cle')->orderByRaw('MAX(l.tiers_nom)')
            ->selectRaw('l.tiers_cle, MAX(l.tiers_nom) AS nom, SUM(l.debit) AS debit, SUM(l.credit) AS credit')->get();
        $lignes = [];
        $t = ['debit' => 0, 'credit' => 0, 'solde_debit' => 0, 'solde_credit' => 0];
        foreach ($tiers as $x) {
            $solde = (int) $x->debit - (int) $x->credit;
            $ligne = ['tiers' => $x->nom ?: ($type === Compte::CLIENT ? 'Client de passage' : 'Fournisseur'), 'debit' => (int) $x->debit, 'credit' => (int) $x->credit, 'solde_debit' => max($solde, 0), 'solde_credit' => max(-$solde, 0), '_style' => 'normal'];
            $lignes[] = $ligne;
            foreach ($t as $k => $_) {
                $t[$k] += $ligne[$k];
            }
        }

        return $this->tableau('Balance auxiliaire ' . ($type === Compte::CLIENT ? 'clients' : 'fournisseurs'), $p, [['tiers', $type === Compte::CLIENT ? 'Client' : 'Fournisseur', 'texte'],
            ['debit', 'Débit', 'montant'], ['credit', 'Crédit', 'montant'], ['solde_debit', 'Solde débiteur', 'montant'], ['solde_credit', 'Solde créditeur', 'montant']], $lignes, $t);
    }

    /**
     * Balance âgée au dernier jour de la période : lignes non lettrées de chaque tiers ; les règlements s'imputent sur les
     * plus anciennes factures ; l'âge se compte depuis la date de la pièce (l'échéance n'est pas portée par l'écriture).
     */
    public function balanceAgee(array $p, string $type): array
    {
        $client = $type === Compte::CLIENT;
        $lignes = $this->lignes()->where('l.tiers_type', $type)->whereNull('l.lettrage_id')->whereDate('e.date_ecriture', '<=', $p['au']->toDateString())
            ->when($this->exercices->ancrage(), fn ($q, $ancrage) => $q->whereDate('e.date_ecriture', '>=', $ancrage))
            ->orderBy('e.date_ecriture')->orderBy('l.id')->select('l.tiers_cle', 'l.tiers_nom', 'e.date_ecriture', 'l.debit', 'l.credit')->get()->groupBy('tiers_cle');

        $tranches = ['0-30 jours' => [0, 30], '31-60 jours' => [31, 60], '61-90 jours' => [61, 90], 'Plus de 90 jours' => [91, PHP_INT_MAX]];
        $rows = [];
        $t = ['t1' => 0, 't2' => 0, 't3' => 0, 't4' => 0, 'avances' => 0, 'total' => 0];
        foreach ($lignes as $cle => $l) {
            $dettes = $l->filter(fn ($x) => (int) ($client ? $x->debit : $x->credit) > 0)->map(fn ($x) => ['date' => $x->date_ecriture, 'reste' => (int) ($client ? $x->debit : $x->credit)])->values()->all();
            $paiements = (int) $l->sum($client ? 'credit' : 'debit');
            foreach ($dettes as &$d) { // les règlements éteignent d'abord les plus anciennes pièces
                $utilise = min($d['reste'], $paiements);
                $d['reste'] -= $utilise;
                $paiements -= $utilise;
            }
            unset($d);
            $ligne = ['tiers' => $l->first()->tiers_nom ?: ($client ? 'Client de passage' : 'Fournisseur'), 't1' => 0, 't2' => 0, 't3' => 0, 't4' => 0, 'avances' => $paiements, 'total' => 0, '_style' => 'normal'];
            foreach ($dettes as $d) {
                $age = max(0, (int) Carbon::parse($d['date'])->diffInDays($p['au']));
                foreach (array_values($tranches) as $i => [$min, $max]) {
                    if ($age >= $min && $age <= $max) {
                        $ligne['t' . ($i + 1)] += $d['reste'];
                    }
                }
            }
            $ligne['total'] = $ligne['t1'] + $ligne['t2'] + $ligne['t3'] + $ligne['t4'] - $ligne['avances'];
            if ($ligne['total'] === 0 && $ligne['avances'] === 0) {
                continue;
            }
            $rows[] = $ligne;
            foreach ($t as $k => $_) {
                $t[$k] += $ligne[$k];
            }
        }
        usort($rows, fn ($a, $b) => $b['total'] <=> $a['total']);
        $colonnes = [['tiers', $client ? 'Client' : 'Fournisseur', 'texte']];
        foreach (array_keys($tranches) as $i => $libelle) {
            $colonnes[] = ['t' . ($i + 1), $libelle, 'montant'];
        }
        $colonnes[] = ['avances', $client ? 'Avances et acomptes reçus' : 'Avances versées', 'montant'];
        $colonnes[] = ['total', $client ? 'Total à encaisser' : 'Total à payer', 'montant'];

        return $this->tableau('Balance âgée ' . ($client ? 'clients' : 'fournisseurs'), $p, $colonnes, $rows, $t,
            resume: [['Âge calculé depuis la date de la pièce, au ' . $p['au']->format('d/m/Y') . ' (les règlements s’imputent sur les plus anciennes pièces non lettrées).', null]]);
    }

    // ------------------------------------------------------ résultat et bilan

    public function resultat(array $p): array
    {
        $comptes = $this->lignes()->whereBetween('e.date_ecriture', [$p['du']->toDateString(), $p['au']->toDateString()])->where('e.nature', '!=', Ecriture::CLOTURE)->whereBetween('c.classe', [6, 8])
            ->groupBy('c.code')->selectRaw('c.code, SUM(l.credit) - SUM(l.debit) AS net')->get()->pluck('net', 'code');
        $rubriques = Compte::whereRaw('LENGTH(code) = 2')->whereBetween('classe', [6, 8])->pluck('libelle', 'code');

        $produits = $charges = [];
        foreach ($comptes as $code => $net) {
            $code = (string) $code; // les clés numériques de pluck() deviennent des entiers
            $net = (int) $net;
            $estProduit = $code[0] === '7' || in_array(substr($code, 0, 2), ['82', '84', '86', '88'], true);
            $rub = substr($code, 0, 2);
            if ($estProduit) {
                $produits[$rub] = ($produits[$rub] ?? 0) + $net;
            } else {
                $charges[$rub] = ($charges[$rub] ?? 0) - $net; // charge positive = débit net
            }
        }
        ksort($produits);
        ksort($charges);
        $totalProduits = array_sum($produits);
        $totalCharges = array_sum($charges);

        $lignes = [['code' => null, 'libelle' => 'PRODUITS', 'montant' => null, '_style' => 'titre']];
        foreach ($produits as $rub => $m) {
            $lignes[] = ['code' => $rub, 'libelle' => $rubriques[$rub] ?? 'Compte ' . $rub, 'montant' => $m, '_style' => 'normal'];
        }
        $lignes[] = ['code' => null, 'libelle' => 'Total des produits', 'montant' => $totalProduits, '_style' => 'total'];
        $lignes[] = ['code' => null, 'libelle' => 'CHARGES', 'montant' => null, '_style' => 'titre'];
        foreach ($charges as $rub => $m) {
            $lignes[] = ['code' => $rub, 'libelle' => $rubriques[$rub] ?? 'Compte ' . $rub, 'montant' => $m, '_style' => 'normal'];
        }
        $lignes[] = ['code' => null, 'libelle' => 'Total des charges', 'montant' => $totalCharges, '_style' => 'total'];
        $lignes[] = ['code' => null, 'libelle' => $totalProduits >= $totalCharges ? 'RÉSULTAT : BÉNÉFICE' : 'RÉSULTAT : PERTE', 'montant' => $totalProduits - $totalCharges, '_style' => 'total'];

        return $this->tableau('Compte de résultat simplifié (par rubriques de classes 6, 7 et 8)', $p, [['code', 'Rubrique', 'texte'], ['libelle', 'Libellé', 'texte'], ['montant', 'Montant', 'montant']], $lignes, null,
            resume: [['Résultat de la période (produits − charges)', $totalProduits - $totalCharges]]);
    }

    /** Bilan simplifié à la date de fin : soldes cumulés depuis le début de l'exercice (à-nouveaux compris), par rubriques de 2 chiffres. */
    public function bilan(array $p): array
    {
        $debut = $p['exercice']?->date_debut->toDateString() ?? $p['du']->toDateString();
        $comptes = $this->lignes()->whereBetween('e.date_ecriture', [$debut, $p['au']->toDateString()])->groupBy('c.code', 'c.classe')->orderBy('c.code')
            ->selectRaw('c.code, c.classe, SUM(l.debit) - SUM(l.credit) AS solde')->get();
        $rubriques = Compte::whereRaw('LENGTH(code) = 2')->whereBetween('classe', [1, 5])->pluck('libelle', 'code');

        $actif = $passif = [];
        $resultat = 0;
        foreach ($comptes as $c) {
            $solde = (int) $c->solde;
            $classe = (int) $c->classe;
            $rub = substr($c->code, 0, 2);
            if ($classe >= 6) {
                $resultat -= $solde; // produits − charges, hors écriture de clôture déjà reportée en 131 / 139
                continue;
            }
            $cote = match (true) {
                $classe === 1 => 'passif',
                $classe <= 3 => 'actif',
                default => $solde >= 0 ? 'actif' : 'passif',
            };
            if ($cote === 'actif') {
                $actif[$rub] = ($actif[$rub] ?? 0) + $solde;
            } else {
                $passif[$rub] = ($passif[$rub] ?? 0) - $solde;
            }
        }
        ksort($actif);
        ksort($passif);
        $totalActif = array_sum($actif);
        $totalPassif = array_sum($passif) + $resultat;

        $lignes = [['code' => null, 'libelle' => 'ACTIF', 'montant' => null, '_style' => 'titre']];
        foreach ($actif as $rub => $m) {
            $lignes[] = ['code' => $rub, 'libelle' => $rubriques[$rub] ?? 'Compte ' . $rub, 'montant' => $m, '_style' => 'normal'];
        }
        $lignes[] = ['code' => null, 'libelle' => 'Total de l’actif', 'montant' => $totalActif, '_style' => 'total'];
        $lignes[] = ['code' => null, 'libelle' => 'PASSIF', 'montant' => null, '_style' => 'titre'];
        foreach ($passif as $rub => $m) {
            $lignes[] = ['code' => $rub, 'libelle' => $rubriques[$rub] ?? 'Compte ' . $rub, 'montant' => $m, '_style' => 'normal'];
        }
        if ($resultat !== 0) {
            $lignes[] = ['code' => null, 'libelle' => $resultat > 0 ? 'Résultat de l’exercice en cours (bénéfice)' : 'Résultat de l’exercice en cours (perte)', 'montant' => $resultat, '_style' => 'normal'];
        }
        $lignes[] = ['code' => null, 'libelle' => 'Total du passif', 'montant' => $totalPassif, '_style' => 'total'];

        return $this->tableau('Bilan simplifié par classes au ' . $p['au']->format('d/m/Y'), $p, [['code', 'Rubrique', 'texte'], ['libelle', 'Libellé', 'texte'], ['montant', 'Montant', 'montant']], $lignes, null,
            resume: [['Contrôle : actif − passif (doit être nul)', $totalActif - $totalPassif]]);
    }

    // -------------------------------------------------------------------- TVA

    /**
     * Déclaration de TVA de la période : TVA collectée (comptes 443x) − TVA déductible (comptes 445x). Un crédit de TVA des
     * périodes précédentes de l'exercice est reporté. Aucun taux n'est utilisé : seuls les montants des écritures comptent.
     */
    public function tva(array $p): array
    {
        $somme = fn (string $prefixe, string $sens, $du, $au) => (int) $this->lignes()->where('c.code', 'like', $prefixe . '%')
            ->whereBetween('e.date_ecriture', [$du, $au])->where('e.nature', '!=', Ecriture::CLOTURE)
            ->selectRaw($sens === 'credit' ? 'COALESCE(SUM(l.credit - l.debit), 0) AS s' : 'COALESCE(SUM(l.debit - l.credit), 0) AS s')->value('s');
        $du = $p['du']->toDateString();
        $au = $p['au']->toDateString();
        $collectee = $somme('443', 'credit', $du, $au);
        $deductible = $somme('445', 'debit', $du, $au);

        $reporte = 0;
        $debutExercice = $p['exercice']?->date_debut->toDateString();
        if ($debutExercice !== null && $debutExercice < $du) {
            $avantNet = $somme('443', 'credit', $debutExercice, $p['du']->copy()->subDay()->toDateString()) - $somme('445', 'debit', $debutExercice, $p['du']->copy()->subDay()->toDateString());
            $reporte = max(-$avantNet, 0);
        }
        $net = $collectee - $deductible - $reporte;

        $detail = $this->lignes()->where(fn ($w) => $w->where('c.code', 'like', '443%')->orWhere('c.code', 'like', '445%'))
            ->whereBetween('e.date_ecriture', [$du, $au])->where('e.nature', '!=', Ecriture::CLOTURE)->orderBy('e.date_ecriture')->orderBy('e.id')
            ->selectRaw("e.date_ecriture AS date, e.numero, e.piece, l.libelle, c.code AS compte, CASE WHEN c.code LIKE '443%' THEN l.credit - l.debit ELSE 0 END AS collectee, CASE WHEN c.code LIKE '445%' THEN l.debit - l.credit ELSE 0 END AS deductible")->get()
            ->map(fn ($l) => ['date' => $l->date, 'numero' => $l->numero, 'piece' => $l->piece, 'libelle' => $l->libelle, 'compte' => $l->compte, 'collectee' => (int) $l->collectee, 'deductible' => (int) $l->deductible, '_style' => 'normal'])->all();

        return $this->tableau('Déclaration de TVA (détail par pièce)', $p, [['date', 'Date', 'date'], ['numero', 'N° d’écriture', 'texte'], ['piece', 'Pièce', 'texte'], ['libelle', 'Libellé', 'texte'],
            ['compte', 'Compte', 'texte'], ['collectee', 'TVA collectée', 'montant'], ['deductible', 'TVA déductible', 'montant']], $detail, ['collectee' => $collectee, 'deductible' => $deductible],
            resume: [
                ['TVA collectée (comptes 443)', $collectee], ['TVA déductible (comptes 445)', $deductible], ['Crédit de TVA reporté des périodes précédentes', $reporte],
                [$net >= 0 ? 'TVA à payer' : 'Crédit de TVA à reporter', abs($net)],
            ], extra: ['collectee' => $collectee, 'deductible' => $deductible, 'credit_reporte' => $reporte, 'a_payer' => max($net, 0), 'credit_a_reporter' => max(-$net, 0)]);
    }

    // ---------------------------------------------------------------- outils

    /** Lignes de comptes d'écritures validées (alias l = ligne, e = écriture, c = compte). */
    private function lignes(): Builder
    {
        return DB::table('compta_lignes AS l')->join('compta_ecritures AS e', 'e.id', '=', 'l.ecriture_id')->join('compta_comptes AS c', 'c.id', '=', 'l.compte_id')->where('e.statut', Ecriture::VALIDEE);
    }

    private function resultats(Builder $requete, bool $paginer, int $parPage = 50): array
    {
        if (! $paginer) {
            return [$requete->get()->map(fn ($l) => ((array) $l) + ['_style' => 'normal'])->all(), null];
        }
        $page = LengthAwarePaginator::resolveCurrentPage();
        $total = DB::query()->fromSub((clone $requete)->select('l.id'), 't')->count();
        $lignes = (clone $requete)->forPage($page, $parPage)->get()->map(fn ($l) => ((array) $l) + ['_style' => 'normal'])->all();

        return [$lignes, new LengthAwarePaginator($lignes, $total, $parPage, $page, ['path' => LengthAwarePaginator::resolveCurrentPath(), 'query' => request()->except('page')])];
    }

    /** @param array<int, array{0: string, 1: string, 2: string}> $colonnes */
    private function tableau(string $titre, array $p, array $colonnes, array $lignes, ?array $totaux, array $resume = [], $pagination = null, ?string $vide = null, array $extra = []): array
    {
        return [
            'titre' => $titre,
            'sous_titre' => ($p['exercice'] ? $p['exercice']->libelle . ' · ' : '') . 'du ' . $p['du']->format('d/m/Y') . ' au ' . $p['au']->format('d/m/Y'),
            'mention' => self::MENTION,
            'colonnes' => array_map(fn ($c) => ['cle' => $c[0], 'libelle' => $c[1], 'type' => $c[2]], $colonnes),
            'lignes' => $lignes, 'totaux' => $totaux, 'resume' => $resume, 'pagination' => $pagination, 'vide' => $vide, 'extra' => $extra,
        ];
    }

    private function date(?string $valeur): ?Carbon
    {
        if ($valeur === null || trim($valeur) === '') {
            return null;
        }
        try {
            return Carbon::createFromFormat('!Y-m-d', $valeur) ?: null;
        } catch (\Throwable) {
            throw new ComptaException('Date invalide : ' . $valeur);
        }
    }
}
