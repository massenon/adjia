<?php

namespace App\Services\Caisse;

use App\Models\Caisse\Session;
use App\Models\Caisse\Vente;
use App\Support\Crm\Csv;
use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Exports CSV de la caisse : UTF-8 avec BOM, séparateur « ; » (Excel), en-têtes français. Toute cellule commençant par
 * = + - @ est neutralisée contre l'injection de formules (les désignations et noms de clients sont saisis par des humains).
 */
class CaisseCsvExporter
{
    private const ENTETES_VENTES = ['Ticket', 'Facture pro forma', 'Date', 'Point de vente', 'Caissier', 'Client', 'Total HT (FCFA)', 'TVA (FCFA)', 'Total TTC (FCFA)', 'Remises (FCFA)', 'Paiements', 'Statut', 'Hors ligne'];

    private const ENTETES_SESSIONS = ['Z', 'Point de vente', 'Caissier', 'Ouverture', 'Clôture', 'Fond de caisse (FCFA)', 'Ventes', 'Total TTC (FCFA)', 'Espèces théoriques (FCFA)', 'Espèces comptées (FCFA)', 'Écart (FCFA)', 'Statut'];

    public function ventes(Builder $requete, string $fichier): StreamedResponse
    {
        return $this->flux($fichier, self::ENTETES_VENTES, function ($ecrire) use ($requete) {
            $requete->with(['pointVente:id,nom', 'caissier:id,name', 'document', 'paiements'])->chunk(500, function ($ventes) use ($ecrire) {
                foreach ($ventes as $v) {
                    /** @var Vente $v */
                    $ecrire([
                        $v->reference(), $v->document?->numero, $v->vendu_le->format('d/m/Y H:i'), $v->pointVente?->nom, $v->caissier?->name, $v->client_nom,
                        $v->total_ht, $v->total_tva, $v->total_ttc, $v->remise_totale,
                        $v->paiements->map(fn ($p) => $p->libelleMode() . ' ' . $p->montant)->implode(' + '), Vente::ETATS[$v->etat()], $v->hors_ligne ? 'Oui' : 'Non',
                    ]);
                }
            });
        });
    }

    public function sessions(Builder $requete, string $fichier): StreamedResponse
    {
        return $this->flux($fichier, self::ENTETES_SESSIONS, function ($ecrire) use ($requete) {
            $requete->with(['pointVente:id,nom', 'caissier:id,name'])->withCount('ventes')->withSum('ventes', 'total_ttc')->chunk(500, function ($sessions) use ($ecrire) {
                foreach ($sessions as $s) {
                    /** @var Session $s */
                    $ecrire([
                        $s->numero_z ?? 'En cours', $s->pointVente?->nom, $s->caissier?->name, $s->ouverte_le->format('d/m/Y H:i'), $s->cloturee_le?->format('d/m/Y H:i'),
                        $s->fond_caisse, $s->ventes_count, (int) $s->ventes_sum_total_ttc, $s->especes_theoriques, $s->especes_comptees, $s->ecart, $s->estOuverte() ? 'Ouverte' : 'Clôturée',
                    ]);
                }
            });
        });
    }

    /** @param callable(callable(array): void): void $remplir */
    private function flux(string $fichier, array $entetes, callable $remplir): StreamedResponse
    {
        return response()->streamDownload(function () use ($entetes, $remplir) {
            $sortie = fopen('php://output', 'w');
            fwrite($sortie, "\xEF\xBB\xBF");
            $ecrire = fn (array $champs) => fputcsv($sortie, array_map(fn ($c) => is_int($c) ? $c : Csv::cellule($c), $champs), Csv::SEPARATEUR);
            $ecrire($entetes);
            $remplir($ecrire);
            fclose($sortie);
        }, $fichier, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
