<?php

namespace App\Services\Compta\Posters;

use App\Models\Caisse\Mouvement;
use App\Models\Caisse\Retour;

/**
 * Mouvement de caisse hors vente.
 * - dépôt : débit caisse, crédit virements de fonds ; retrait : l'inverse (le compte de contrepartie se règle dans Paramètres) ;
 * - dépense : débit du compte de charge « à préciser » (6588 par défaut) : l'écriture reste en BROUILLON jusqu'à ce que la
 *   nature de la charge soit choisie (corriger le compte puis valider) ;
 * - remboursement d'un retour : débit 411 du client, crédit du compte de trésorerie du mode de remboursement.
 * Journal CA (ou MM pour un remboursement Mobile Money).
 */
class MouvementCaissePoster extends Poster
{
    public const EVENEMENT = 'mouvement';

    public function construire(Mouvement $mouvement): EcritureAPoster
    {
        $mode = $mouvement->mode ?: 'especes';
        $caisse = $this->compteTresorerie($mode);
        $libelle = $mouvement->libelleType() . ' de caisse : ' . $mouvement->motif;
        $e = new EcritureAPoster($this->journalTresorerie($mode), $mouvement->created_at, $mouvement->justificatif, $libelle, 'caisse_mouvement', $mouvement->id, self::EVENEMENT);
        $montant = (int) $mouvement->montant;
        $mode = 'Mode « ' . $this->libelleMode($mode) . ' »';

        match ($mouvement->type) {
            Mouvement::DEPOT => $e->ligne($caisse, $libelle, $montant, 0, null, $mode)
                ->ligne($this->mapping->code('virement_interne'), $libelle, 0, $montant, null, 'Virements de fonds'),
            Mouvement::RETRAIT => $e->ligne($this->mapping->code('virement_interne'), $libelle, $montant, 0, null, 'Virements de fonds')
                ->ligne($caisse, $libelle, 0, $montant, null, $mode),
            Mouvement::DEPENSE => $e->ligne($this->mapping->code('depense_caisse'), $libelle, $montant, 0, null, 'Dépense de caisse')
                ->ligne($caisse, $libelle, 0, $montant, null, $mode)
                ->message('Précisez la nature de la dépense : remplacez le compte de charge par celui qui convient (loyer, transport…), puis validez.'),
            default => $this->remboursement($e, $mouvement, $caisse, $libelle, $montant),
        };

        // La dépense de caisse attend un choix de l'utilisateur : le compte par défaut ne suffit pas à valider.
        return $e;
    }

    private function remboursement(EcritureAPoster $e, Mouvement $mouvement, ?string $caisse, string $libelle, int $montant): void
    {
        $retour = $mouvement->retour_id ? Retour::with('vente:id,client_id,client_nom')->find($mouvement->retour_id) : null;
        $tiers = ['type' => 'client', 'id' => (int) ($retour?->vente?->client_id ?? 0), 'nom' => $retour?->vente?->client_nom ?: 'Client de passage'];
        $e->ligne($this->mapping->code('client'), $libelle, $montant, 0, $tiers, 'Clients')
            ->ligne($caisse, $libelle, 0, $montant, null, 'Mode de remboursement');
    }
}
