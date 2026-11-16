<?php

namespace App\Models\Caisse;

use App\Exceptions\Caisse\CaisseException;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Session de caisse : ouverte avec un fond de caisse, clôturée avec un comptage. Une fois clôturée, plus rien ne change
 * (le rapport Z est figé). Une seule session ouverte par point de vente (colonne unique cle_ouverte).
 */
class Session extends Model
{
    public const OUVERTE = 'ouverte';
    public const CLOTUREE = 'cloturee';

    protected $table = 'caisse_sessions';

    protected $guarded = ['id'];

    protected $casts = [
        'ouverte_le' => 'datetime', 'cloturee_le' => 'datetime', 'rapport' => 'array',
        'fond_caisse' => 'integer', 'especes_theoriques' => 'integer', 'especes_comptees' => 'integer', 'ecart' => 'integer',
    ];

    protected static function booted(): void
    {
        static::updating(function (self $s) {
            if ($s->getOriginal('statut') === self::CLOTUREE) {
                throw new CaisseException('Cette session est clôturée : elle ne peut plus être modifiée.');
            }
        });
        static::deleting(fn () => throw new CaisseException('Une session de caisse ne peut pas être supprimée.'));
    }

    public function pointVente()
    {
        return $this->belongsTo(PointVente::class, 'point_vente_id');
    }

    public function caissier()
    {
        return $this->belongsTo(User::class, 'caissier_id');
    }

    public function ventes()
    {
        return $this->hasMany(Vente::class, 'session_id');
    }

    public function mouvements()
    {
        return $this->hasMany(Mouvement::class, 'session_id');
    }

    public function estOuverte(): bool
    {
        return $this->statut === self::OUVERTE;
    }
}
