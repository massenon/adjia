<?php

namespace App\Models\Compta;

use App\Exceptions\Compta\EcritureImmuableException;
use Illuminate\Database\Eloquent\Model;

/**
 * Ligne d'écriture (montants entiers FCFA). Les lignes d'une écriture validée sont figées : seuls le lettrage et le
 * pointage bancaire, qui ne changent aucun montant, peuvent encore être renseignés.
 */
class Ligne extends Model
{
    private const MUTABLES = ['lettrage_id', 'rapprochement_id', 'updated_at'];

    protected $table = 'compta_lignes';

    protected $guarded = ['id'];

    protected $casts = ['debit' => 'integer', 'credit' => 'integer'];

    protected static function booted(): void
    {
        static::creating(function (self $l) {
            if (self::parentValidee($l->ecriture_id)) {
                throw new EcritureImmuableException('Une écriture validée ne peut pas recevoir de nouvelle ligne.');
            }
        });
        static::updating(function (self $l) {
            if (array_diff(array_keys($l->getDirty()), self::MUTABLES) !== [] && self::parentValidee($l->ecriture_id)) {
                throw new EcritureImmuableException('Les lignes d’une écriture validée ne peuvent plus être modifiées.');
            }
        });
        static::deleting(function (self $l) {
            if (self::parentValidee($l->ecriture_id)) {
                throw new EcritureImmuableException('Les lignes d’une écriture validée ne peuvent pas être supprimées.');
            }
        });
    }

    private static function parentValidee(?int $ecritureId): bool
    {
        return $ecritureId !== null && Ecriture::whereKey($ecritureId)->where('statut', Ecriture::VALIDEE)->exists();
    }

    public function ecriture()
    {
        return $this->belongsTo(Ecriture::class, 'ecriture_id');
    }

    public function compte()
    {
        return $this->belongsTo(Compte::class, 'compte_id');
    }

    public function lettrage()
    {
        return $this->belongsTo(Lettrage::class, 'lettrage_id');
    }

    /** Clé de regroupement par tiers : « client:12 ». */
    public static function cleTiers(?string $type, ?int $id): ?string
    {
        return $type === null ? null : $type . ':' . (int) $id;
    }
}
