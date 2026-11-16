<?php

namespace App\Console\Commands;

use App\Models\Caisse\Mouvement as MouvementCaisse;
use App\Models\Caisse\Session;
use App\Models\Compta\Compte;
use App\Models\Compta\Ecriture;
use App\Models\Facturation\Document;
use App\Models\Facturation\Paiement;
use App\Models\Stock\Mouvement as MouvementStock;
use App\Services\Compta\Comptabilisation;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

/**
 * Rattrape la comptabilité des documents existants (factures, avoirs, paiements, réceptions d'achat, mouvements et
 * clôtures de caisse). Idempotent : une écriture déjà générée n'est jamais dupliquée ni modifiée ; les brouillons
 * (compte manquant, exercice fermé…) sont retentés. À relancer après avoir corrigé la cause d'un brouillon.
 */
class ComptaGenererCommand extends Command
{
    protected $signature = 'compta:generer {--depuis= : Date de début (AAAA-MM-JJ) ; sans option, tous les documents}';

    protected $description = 'Génère (ou complète) les écritures comptables des documents existants, sans doublon.';

    public function handle(Comptabilisation $compta): int
    {
        if (! Schema::hasTable('compta_ecritures')) {
            $this->error('Les tables de la comptabilité sont absentes : lancez d’abord « php artisan migrate ».');

            return self::FAILURE;
        }
        if (! Compte::query()->exists()) {
            $this->error('Le plan comptable est vide : lancez « php artisan db:seed --class=ComptaPlanComptableSeeder ».');

            return self::FAILURE;
        }
        $depuis = null;
        if ($this->option('depuis') !== null) {
            try {
                $depuis = Carbon::createFromFormat('Y-m-d', (string) $this->option('depuis'))->startOfDay();
            } catch (\Throwable) {
                $this->error('Date invalide : utilisez le format AAAA-MM-JJ (ex. 2026-01-01).');

                return self::FAILURE;
            }
        }

        $avant = Ecriture::count();
        $examines = 0;

        Document::whereIn('type', [Document::FACTURE, Document::AVOIR])->where('statut', '!=', Document::BROUILLON)->whereNotNull('numero')
            ->when($depuis, fn ($q) => $q->whereDate('date_emission', '>=', $depuis->toDateString()))
            ->orderBy('date_emission')->orderBy('id')->chunk(200, function ($documents) use ($compta, &$examines) {
                foreach ($documents as $document) {
                    $compta->document($document);
                    $examines++;
                }
            });
        Paiement::with('document')->when($depuis, fn ($q) => $q->whereDate('date_paiement', '>=', $depuis->toDateString()))
            ->orderBy('date_paiement')->orderBy('id')->chunk(200, function ($paiements) use ($compta, &$examines) {
                foreach ($paiements as $paiement) {
                    $compta->paiement($paiement);
                    $examines++;
                }
            });
        MouvementStock::where('type', MouvementStock::ENTREE_ACHAT)->whereNotNull('reference_document')
            ->when($depuis, fn ($q) => $q->whereDate('date_mouvement', '>=', $depuis->toDateString()))
            ->orderBy('date_mouvement')->orderBy('id')->chunk(200, function ($mouvements) use ($compta, &$examines) {
                foreach ($mouvements as $mouvement) {
                    $compta->receptionAchat($mouvement);
                    $examines++;
                }
            });
        MouvementCaisse::when($depuis, fn ($q) => $q->whereDate('created_at', '>=', $depuis->toDateString()))
            ->orderBy('created_at')->orderBy('id')->chunk(200, function ($mouvements) use ($compta, &$examines) {
                foreach ($mouvements as $mouvement) {
                    $compta->mouvementCaisse($mouvement);
                    $examines++;
                }
            });
        Session::where('statut', Session::CLOTUREE)->when($depuis, fn ($q) => $q->whereDate('cloturee_le', '>=', $depuis->toDateString()))
            ->orderBy('cloturee_le')->orderBy('id')->chunk(200, function ($sessions) use ($compta, &$examines) {
                foreach ($sessions as $session) {
                    $compta->clotureCaisse($session);
                    $examines++;
                }
            });

        $this->info($examines . ' élément(s) examiné(s), ' . (Ecriture::count() - $avant) . ' écriture(s) créée(s).');
        $this->line(Ecriture::where('statut', Ecriture::VALIDEE)->count() . ' écriture(s) validée(s) au total, ' . ($brouillons = Ecriture::where('statut', Ecriture::BROUILLON)->count()) . ' brouillon(s) à traiter.');
        if ($brouillons > 0) {
            $this->warn('Ouvrez Comptabilité > Écritures (filtre « Brouillon ») : le message de chaque écriture explique ce qui manque (compte, exercice, période).');
        }

        return self::SUCCESS;
    }
}
