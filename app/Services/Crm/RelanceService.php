<?php

namespace App\Services\Crm;

use App\Models\Crm\Relance;
use Illuminate\Support\Facades\DB;

class RelanceService
{
    public function __construct(private InteractionService $interactions)
    {
    }

    /**
     * Marque une relance comme faite et journalise l'interaction correspondante.
     * Idempotent : une relance déjà traitée n'est pas rejouée. Retourne false dans ce cas.
     */
    public function marquerFaite(Relance $relance, ?int $auteurId): bool
    {
        return DB::transaction(function () use ($relance, $auteurId) {
            $relance = Relance::with('client')->lockForUpdate()->find($relance->id);
            if ($relance === null || $relance->statut !== 'a_faire') {
                return false;
            }

            $relance->update(['statut' => 'fait', 'fait_le' => now()]);

            $resume = 'Relance effectuée par ' . mb_strtolower(Relance::CANAUX[$relance->canal]) . '.';
            if ($relance->message) {
                $resume .= ' Message : ' . $relance->message;
            }
            $this->interactions->enregistrer($relance->client, [
                'type' => $relance->canal,
                'resume' => $resume,
            ], $auteurId);

            return true;
        });
    }
}
