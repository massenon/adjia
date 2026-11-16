<?php

namespace App\Services\Compta\Posters;

use Carbon\CarbonInterface;

/**
 * Description d'une écriture automatique, construite par un Poster puis enregistrée par PostingService.
 * Les messages signalent ce qui empêche la validation (compte non configuré, totaux incohérents…) : l'écriture reste alors en brouillon.
 */
class EcritureAPoster
{
    /** @var array<int, array<string, mixed>> */
    public array $lignes = [];

    /** @var array<int, string> */
    public array $messages = [];

    public function __construct(
        public string $journal,
        public CarbonInterface $date,
        public ?string $piece,
        public string $libelle,
        public string $sourceType,
        public int $sourceId,
        public string $evenement,
        public string $nature = 'normale',
    ) {
    }

    /** @param array{type: string, id: ?int, nom: ?string}|null $tiers */
    public function ligne(?string $compte, string $libelle, int $debit, int $credit, ?array $tiers = null, ?string $descriptionManquant = null): self
    {
        if ($debit === 0 && $credit === 0) {
            return $this;
        }
        if ($compte === null) {
            $this->messages[] = 'Aucun compte n’est configuré pour « ' . ($descriptionManquant ?? $libelle) . ' » : choisissez-le dans Comptabilité > Paramètres.';
        }
        $this->lignes[] = [
            'compte' => $compte, 'libelle' => $libelle, 'debit' => $debit, 'credit' => $credit,
            'tiers_type' => $tiers['type'] ?? null, 'tiers_id' => $tiers['id'] ?? null, 'tiers_nom' => $tiers['nom'] ?? null,
        ];

        return $this;
    }

    /** Ajoute le montant net d'un compte : au débit s'il est positif, au crédit s'il est négatif. */
    public function net(?string $compte, string $libelle, int $montantDebiteur, ?string $descriptionManquant = null): self
    {
        return $this->ligne($compte, $libelle, max($montantDebiteur, 0), max(-$montantDebiteur, 0), null, $descriptionManquant);
    }

    public function message(string $texte): self
    {
        $this->messages[] = $texte;

        return $this;
    }

    /** Écart entre débits et crédits (0 attendu). */
    public function ecart(): int
    {
        return (int) array_sum(array_column($this->lignes, 'debit')) - (int) array_sum(array_column($this->lignes, 'credit'));
    }
}
