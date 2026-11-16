<?php

namespace App\Services\Compta;

use App\Models\Caisse\Mouvement as MouvementCaisse;
use App\Models\Caisse\Session;
use App\Models\Compta\Depense;
use App\Models\Compta\Ecriture;
use App\Models\Facturation\Document;
use App\Models\Facturation\Paiement;
use App\Models\Stock\Mouvement as MouvementStock;
use App\Services\Compta\Posters\AvoirPoster;
use App\Services\Compta\Posters\ClotureCaissePoster;
use App\Services\Compta\Posters\DepensePoster;
use App\Services\Compta\Posters\FactureEmisePoster;
use App\Services\Compta\Posters\MouvementCaissePoster;
use App\Services\Compta\Posters\PaiementPoster;
use App\Services\Compta\Posters\ReceptionAchatPoster;
use Illuminate\Support\Facades\Schema;

/**
 * Point d'entrée de la comptabilisation automatique : un déclencheur par événement des autres modules. Chaque méthode est
 * idempotente (clé de source unique) et ne lève jamais d'exception vers l'appelant : une erreur est journalisée et la
 * facture, la vente ou la réception se poursuit normalement.
 */
class Comptabilisation
{
    private static ?bool $actif = null;

    public function __construct(
        private PostingService $postage,
        private FactureEmisePoster $factures,
        private AvoirPoster $avoirs,
        private PaiementPoster $paiements,
        private ReceptionAchatPoster $receptions,
        private MouvementCaissePoster $mouvementsCaisse,
        private ClotureCaissePoster $clotures,
        private DepensePoster $depenses,
        private JournalEntryService $ecritures,
    ) {
    }

    /** Faux tant que les tables de la comptabilité n'existent pas (avant la migration) ou si COMPTA_AUTO=false. */
    public static function actif(): bool
    {
        return self::$actif ??= (bool) config('compta.automatique', true) && Schema::hasTable('compta_ecritures');
    }

    public static function reinitialiser(): void
    {
        self::$actif = null;
    }

    public function document(Document $document): ?Ecriture
    {
        if (! self::actif() || $document->estBrouillon() || $document->numero === null) {
            return null;
        }

        return match ($document->type) {
            Document::FACTURE => $this->essayer(fn () => $this->postage->poster($this->factures->construire($document)), 'facture ' . $document->numero),
            Document::AVOIR => $this->essayer(fn () => $this->postage->poster($this->avoirs->construire($document)), 'avoir ' . $document->numero),
            default => null,
        };
    }

    public function paiement(Paiement $paiement): ?Ecriture
    {
        return self::actif() ? $this->essayer(fn () => $this->postage->poster($this->paiements->construire($paiement)), 'paiement ' . $paiement->id) : null;
    }

    /** Paiement supprimé : l'écriture est supprimée si elle est encore en brouillon, extournée si elle est validée. */
    public function paiementSupprime(Paiement $paiement): void
    {
        if (self::actif()) {
            $this->annuler('fact_paiement', $paiement->id, PaiementPoster::EVENEMENT, 'paiement supprimé ' . $paiement->id);
        }
    }

    public function receptionAchat(MouvementStock $mouvement): ?Ecriture
    {
        if (! self::actif()) {
            return null;
        }

        return $this->essayer(function () use ($mouvement) {
            $modele = $this->receptions->construire($mouvement);

            return $modele === null ? null : $this->postage->poster($modele);
        }, 'réception ' . $mouvement->id);
    }

    public function mouvementCaisse(MouvementCaisse $mouvement): ?Ecriture
    {
        return self::actif() ? $this->essayer(fn () => $this->postage->poster($this->mouvementsCaisse->construire($mouvement)), 'mouvement de caisse ' . $mouvement->id) : null;
    }

    public function clotureCaisse(Session $session): ?Ecriture
    {
        if (! self::actif()) {
            return null;
        }

        return $this->essayer(function () use ($session) {
            $modele = $this->clotures->construire($session);

            return $modele === null ? null : $this->postage->poster($modele);
        }, 'clôture de caisse ' . $session->id);
    }

    public function depense(Depense $depense, ?int $userId = null): Ecriture
    {
        return $this->postage->poster($this->depenses->construire($depense), $userId);
    }

    private function annuler(string $type, int $id, string $evenement, string $contexte): void
    {
        $this->essayer(function () use ($type, $id, $evenement) {
            $ecriture = Ecriture::where('source_type', $type)->where('source_id', $id)->where('source_event', $evenement)->first();
            if ($ecriture === null) {
                return null;
            }

            return $ecriture->estValidee() ? $this->ecritures->extourner($ecriture, null, null, 'source supprimée') : $this->ecritures->supprimerBrouillon($ecriture, null);
        }, $contexte);
    }

    private function essayer(callable $action, string $contexte): ?Ecriture
    {
        $resultat = PostingService::sansBloquer($action, $contexte);

        return $resultat instanceof Ecriture ? $resultat : null;
    }
}
