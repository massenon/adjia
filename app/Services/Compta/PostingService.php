<?php

namespace App\Services\Compta;

use App\Exceptions\Compta\ComptaException;
use App\Models\Compta\Ecriture;
use App\Services\Compta\Posters\EcritureAPoster;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Enregistre les écritures automatiques de façon IDEMPOTENTE : la clé (source_type, source_id, source_event) est unique,
 * rejouer un événement ne crée donc jamais de doublon. Une écriture déjà validée n'est jamais touchée ; un brouillon
 * (compte manquant, exercice fermé, période verrouillée…) est reconstruit puis re-validé à chaque nouvelle tentative.
 */
class PostingService
{
    public function __construct(private JournalEntryService $ecritures, private ExerciceService $exercices)
    {
    }

    public function poster(EcritureAPoster $modele, ?int $userId = null): Ecriture
    {
        return DB::transaction(function () use ($modele, $userId) {
            $existante = Ecriture::where('source_type', $modele->sourceType)->where('source_id', $modele->sourceId)
                ->where('source_event', $modele->evenement)->lockForUpdate()->first();
            // Validée : jamais touchée. Brouillon sans message : corrigé à la main par l'utilisateur, à ne pas écraser.
            if ($existante !== null && ($existante->estValidee() || $existante->message === null)) {
                return $existante;
            }
            if ($modele->ecart() !== 0) {
                $modele->message('Les montants ne s’équilibrent pas (écart de ' . $modele->ecart() . ' FCFA) : vérifiez le document source.');
            }

            $this->exercices->assurerPourDate($modele->date);
            $entete = [
                'journal' => $modele->journal, 'date_ecriture' => $modele->date, 'piece' => $modele->piece, 'libelle' => $modele->libelle,
                'nature' => $modele->nature, 'source_type' => $modele->sourceType, 'source_id' => $modele->sourceId, 'source_event' => $modele->evenement,
                'message' => $modele->messages === [] ? null : implode(' ', array_unique($modele->messages)),
            ];
            $ecriture = $existante === null
                ? $this->ecritures->creerBrouillon($entete, $modele->lignes, $userId)
                : $this->ecritures->modifierBrouillon($existante, $entete, $modele->lignes, $userId);

            if ($modele->messages !== []) {
                return $ecriture;
            }
            try {
                return $this->ecritures->valider($ecriture, $userId);
            } catch (ComptaException $e) {
                $ecriture->forceFill(['message' => $e->getMessage()])->save();

                return $ecriture;
            }
        });
    }

    /**
     * Exécute une comptabilisation sans jamais bloquer le module appelant (facture, paiement, réception…) :
     * toute erreur est journalisée, la transaction de l'appelant n'est pas annulée.
     */
    public static function sansBloquer(callable $action, string $contexte): ?Ecriture
    {
        try {
            return $action();
        } catch (\Throwable $e) {
            Log::error('compta.comptabilisation', ['contexte' => $contexte, 'erreur' => get_class($e), 'message' => $e->getMessage()]);

            return null;
        }
    }
}
