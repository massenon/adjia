<?php

namespace App\Services\Facturation;

use App\Models\Facturation\Document;
use App\Support\Crm\Csv;
use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Export CSV des documents filtrés : UTF-8 avec BOM, séparateur « ; » (Excel), en-têtes français,
 * cellules commençant par = + - @ neutralisées (injection de formule).
 */
class DocumentCsvExporter
{
    private const ENTETES = [
        'Numéro', 'Type', 'Statut', 'Client', 'Entreprise', 'E-mail', 'Téléphone', 'Objet', 'Date d’émission', 'Échéance / validité',
        'Total HT (FCFA)', 'TVA (FCFA)', 'Total TTC (FCFA)', 'Avoirs (FCFA)', 'Payé (FCFA)', 'Solde (FCFA)', 'Facture pro forma ou devis d’origine',
    ];

    public function telecharger(Builder $requete, string $nomFichier): StreamedResponse
    {
        return response()->streamDownload(function () use ($requete) {
            $sortie = fopen('php://output', 'w');
            fwrite($sortie, "\xEF\xBB\xBF");
            $this->ligne($sortie, self::ENTETES);
            $requete->with('parent:id,numero')->chunk(500, function ($documents) use ($sortie) {
                foreach ($documents as $d) {
                    $this->ligne($sortie, $this->champs($d));
                }
            });
            fclose($sortie);
        }, $nomFichier, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function champs(Document $d): array
    {
        $facture = $d->estFacture();

        return [
            $d->numero ?? 'Brouillon',
            $d->libelleType(),
            $d->libelleStatut(),
            $d->client_nom,
            $d->client_entreprise,
            $d->client_email,
            $d->client_telephone,
            $d->objet,
            $d->date_emission?->format('d/m/Y'),
            ($d->estDevis() ? $d->validite_jusqu_au : $d->date_echeance)?->format('d/m/Y'),
            $d->total_ht,
            $d->total_tva,
            $d->total_ttc,
            $facture ? $d->montant_avoirs : '',
            $facture ? $d->montant_paye : '',
            $facture ? $d->solde() : '',
            $d->parent?->numero,
        ];
    }

    private function ligne($sortie, array $cellules): void
    {
        fputcsv($sortie, array_map([Csv::class, 'cellule'], $cellules), Csv::SEPARATEUR);
    }
}
