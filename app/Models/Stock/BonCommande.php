<?php

namespace App\Models\Stock;

use Illuminate\Database\Eloquent\Model;

/** Bon de commande fournisseur. Le numéro (BC-AAAA-0001) n'est attribué qu'à l'émission. */
class BonCommande extends Model
{
    public const BROUILLON = 'brouillon';
    public const ENVOYE = 'envoye';
    public const PARTIEL = 'recu_partiellement';
    public const RECU = 'recu';
    public const ANNULE = 'annule';

    public const STATUTS = [
        self::BROUILLON => 'Brouillon',
        self::ENVOYE => 'Envoyé',
        self::PARTIEL => 'Reçu partiellement',
        self::RECU => 'Reçu',
        self::ANNULE => 'Annulé',
    ];

    /** Bons dont la marchandise est attendue. */
    public const OUVERTS = [self::BROUILLON, self::ENVOYE, self::PARTIEL];

    protected const BADGES = [
        self::BROUILLON => 'adm-badge--muted', self::ENVOYE => 'adm-badge--info', self::PARTIEL => 'adm-badge--warning',
        self::RECU => 'adm-badge--success', self::ANNULE => 'adm-badge--danger',
    ];

    protected $table = 'stock_bons_commande';

    protected $attributes = ['statut' => self::BROUILLON, 'total' => 0];

    protected $guarded = ['id', 'numero', 'statut', 'total'];

    protected $casts = ['date_emission' => 'date', 'date_livraison_prevue' => 'date', 'total' => 'integer'];

    public function fournisseur()
    {
        return $this->belongsTo(Fournisseur::class, 'fournisseur_id');
    }

    public function emplacement()
    {
        return $this->belongsTo(Emplacement::class, 'emplacement_id');
    }

    public function lignes()
    {
        return $this->hasMany(BonCommandeLigne::class, 'bon_commande_id')->orderBy('id');
    }

    public function estBrouillon(): bool
    {
        return $this->statut === self::BROUILLON;
    }

    /** Attend encore de la marchandise (envoyé ou partiellement reçu). */
    public function estAttendu(): bool
    {
        return in_array($this->statut, [self::ENVOYE, self::PARTIEL], true);
    }

    public function estEnRetard(): bool
    {
        return $this->estAttendu() && $this->date_livraison_prevue !== null && $this->date_livraison_prevue->lt(today());
    }

    public function libelleStatut(): string
    {
        return self::STATUTS[$this->statut] ?? $this->statut;
    }

    public function classeBadge(): string
    {
        return self::BADGES[$this->statut] ?? 'adm-badge--muted';
    }

    public function reference(): string
    {
        return $this->numero ?? 'Brouillon n° ' . $this->id;
    }
}
