<?php

namespace App\Models\Stock;

use Illuminate\Database\Eloquent\Model;

/** Session de comptage d'un emplacement. La validation génère les mouvements d'ajustement. */
class Inventaire extends Model
{
    public const EN_COURS = 'en_cours';
    public const VALIDE = 'valide';
    public const ANNULE = 'annule';

    public const STATUTS = [self::EN_COURS => 'En cours', self::VALIDE => 'Validé', self::ANNULE => 'Annulé'];

    protected $table = 'stock_inventaires';

    protected $attributes = ['statut' => self::EN_COURS];

    protected $guarded = ['id', 'statut'];

    protected $casts = ['date_inventaire' => 'date', 'valide_le' => 'datetime'];

    public function emplacement()
    {
        return $this->belongsTo(Emplacement::class, 'emplacement_id');
    }

    public function lignes()
    {
        return $this->hasMany(InventaireLigne::class, 'inventaire_id')->orderBy('id');
    }

    public function estEnCours(): bool
    {
        return $this->statut === self::EN_COURS;
    }

    public function reference(): string
    {
        return 'INV-' . str_pad((string) $this->id, 4, '0', STR_PAD_LEFT);
    }
}
