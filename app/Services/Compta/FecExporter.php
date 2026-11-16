<?php

namespace App\Services\Compta;

use App\Models\Compta\Ecriture;
use App\Support\Crm\Csv;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Export du journal au format « FEC-like » pour l'expert-comptable : une ligne par ligne d'écriture VALIDÉE, 18 colonnes
 * inspirées du Fichier des Écritures Comptables, mais ce n'est PAS un FEC réglementaire (celui-ci relève de la DGI et du
 * cadre fiscal local, non vérifiés ici). Dates AAAAMMJJ, montants entiers en FCFA, séparateur « ; », UTF-8 avec BOM.
 */
class FecExporter
{
    public const COLONNES = [
        'JournalCode' => 'Code du journal', 'JournalLib' => 'Libellé du journal', 'EcritureNum' => 'Numéro séquentiel de l’écriture', 'EcritureDate' => 'Date de l’écriture (AAAAMMJJ)',
        'CompteNum' => 'Numéro de compte SYSCOHADA', 'CompteLib' => 'Libellé du compte', 'CompAuxNum' => 'Compte auxiliaire (C = client, F = fournisseur + identifiant ; C0 = client de passage)',
        'CompAuxLib' => 'Libellé du tiers', 'PieceRef' => 'Référence de la pièce', 'PieceDate' => 'Date de la pièce (= date de l’écriture)', 'EcritureLib' => 'Libellé de l’écriture',
        'Debit' => 'Débit (FCFA entier)', 'Credit' => 'Crédit (FCFA entier)', 'EcritureLet' => 'Lettre de lettrage', 'DateLet' => 'Date du lettrage (AAAAMMJJ)',
        'ValidDate' => 'Date de validation (AAAAMMJJ)', 'Montantdevise' => 'Montant en devise (vide : FCFA uniquement)', 'Idevise' => 'Devise (vide : FCFA uniquement)',
    ];

    public function telecharger(?int $exerciceId, ?string $du, ?string $au, string $nomFichier): StreamedResponse
    {
        $requete = DB::table('compta_lignes AS l')->join('compta_ecritures AS e', 'e.id', '=', 'l.ecriture_id')->join('compta_journaux AS j', 'j.id', '=', 'e.journal_id')
            ->join('compta_comptes AS c', 'c.id', '=', 'l.compte_id')->leftJoin('compta_lettrages AS t', 't.id', '=', 'l.lettrage_id')
            ->where('e.statut', Ecriture::VALIDEE)
            ->when($exerciceId, fn ($q) => $q->where('e.exercice_id', $exerciceId))
            ->when($du, fn ($q) => $q->whereDate('e.date_ecriture', '>=', $du))
            ->when($au, fn ($q) => $q->whereDate('e.date_ecriture', '<=', $au))
            ->orderBy('e.date_ecriture')->orderBy('e.id')->orderBy('l.position')
            ->select('j.code AS journal', 'j.libelle AS journal_libelle', 'e.numero', 'e.date_ecriture', 'c.code AS compte', 'c.libelle AS compte_libelle', 'l.tiers_type', 'l.tiers_id', 'l.tiers_nom',
                'e.piece', 'l.libelle AS ligne_libelle', 'e.libelle AS ecriture_libelle', 'l.debit', 'l.credit', 't.lettre', 't.created_at AS lettrage_le', 'e.validee_le');

        return response()->streamDownload(function () use ($requete) {
            $f = fopen('php://output', 'w');
            fwrite($f, "\xEF\xBB\xBF");
            fputcsv($f, array_keys(self::COLONNES), Csv::SEPARATEUR);
            $date = fn ($v) => $v ? Carbon::parse($v)->format('Ymd') : '';
            foreach ($requete->cursor() as $l) {
                $aux = $l->tiers_type ? ($l->tiers_type === 'client' ? 'C' : 'F') . (int) $l->tiers_id : '';
                fputcsv($f, array_map([Csv::class, 'cellule'], [
                    $l->journal, $l->journal_libelle, $l->numero, $date($l->date_ecriture), $l->compte, $l->compte_libelle, $aux, $l->tiers_nom, $l->piece,
                    $date($l->date_ecriture), $l->ligne_libelle ?: $l->ecriture_libelle, (int) $l->debit, (int) $l->credit, $l->lettre, $date($l->lettrage_le), $date($l->validee_le), '', '',
                ]), Csv::SEPARATEUR);
            }
            fclose($f);
        }, $nomFichier, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
