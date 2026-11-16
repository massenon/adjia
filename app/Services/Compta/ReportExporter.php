<?php

namespace App\Services\Compta;

use App\Services\Facturation\Parametres;
use App\Services\Facturation\PdfRenderer;
use App\Support\Crm\Csv;
use Carbon\Carbon;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Exports CSV et PDF d'un état (voir ReportService) : même contenu que l'écran, avec la mention « état préliminaire ».
 * CSV : en-têtes français, UTF-8 avec BOM, séparateur « ; », cellules de texte commençant par = + - @ neutralisées
 * (injection de formule) ; les montants sont des entiers FCFA bruts. PDF : DejaVu Sans, pagination et totaux.
 */
class ReportExporter
{
    public function __construct(private PdfRenderer $pdf, private Parametres $facturation)
    {
    }

    public function csv(array $t, string $nomFichier): StreamedResponse
    {
        return response()->streamDownload(function () use ($t) {
            $f = fopen('php://output', 'w');
            fwrite($f, "\xEF\xBB\xBF");
            $ligne = fn (array $cellules) => fputcsv($f, array_map([Csv::class, 'cellule'], $cellules), Csv::SEPARATEUR);
            $ligne([$t['titre']]);
            $ligne([$t['sous_titre']]);
            $ligne([$t['mention']]);
            foreach ($t['resume'] as [$libelle, $montant]) {
                $ligne([$libelle, $montant === null ? '' : $montant]);
            }
            fwrite($f, "\r\n");
            $ligne(array_column($t['colonnes'], 'libelle'));
            foreach ($t['lignes'] as $l) {
                fputcsv($f, array_map(fn ($c) => $this->cellule($l[$c['cle']] ?? null, $c['type']), $t['colonnes']), Csv::SEPARATEUR);
            }
            if ($t['totaux'] !== null) {
                $total = array_map(fn ($c) => isset($t['totaux'][$c['cle']]) ? $t['totaux'][$c['cle']] : '', $t['colonnes']);
                $total[0] = 'TOTAL';
                fputcsv($f, $total, Csv::SEPARATEUR);
            }
            fclose($f);
        }, $nomFichier, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function pdf(array $t, string $nomFichier): Response
    {
        $societe = $this->facturation->get('raison_sociale') ?: config('app.name');
        $contenu = $this->pdf->depuisHtml(view('compta.pdf', ['t' => $t, 'societe' => $societe, 'genere' => Carbon::now()])->render(), $t['titre'], $societe);

        return response($contenu, 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'attachment; filename="' . $nomFichier . '"']);
    }

    public static function nomFichier(string $type, string $extension): string
    {
        return 'compta-' . $type . '-' . now()->format('Ymd-His') . '.' . $extension;
    }

    private function cellule(mixed $valeur, string $type): mixed
    {
        if ($valeur === null || $valeur === '') {
            return '';
        }

        return match ($type) {
            'montant' => (int) $valeur,
            'date' => Carbon::parse($valeur)->format('d/m/Y'),
            default => Csv::cellule($valeur),
        };
    }
}
