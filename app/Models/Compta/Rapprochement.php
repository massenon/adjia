<?php

namespace App\Models\Compta;

use Illuminate\Database\Eloquent\Model;

/** Rapprochement bancaire simple d'un compte de trésorerie à la date d'un relevé. */
class Rapprochement extends Model
{
    public const EN_COURS = 'en_cours';
    public const VALIDE = 'valide';

    protected $table = 'compta_rapprochements';

    protected $guarded = ['id'];

    protected $casts = ['date_releve' => 'date', 'solde_releve' => 'integer', 'valide_le' => 'datetime'];

    public function compte()
    {
        return $this->belongsTo(Compte::class, 'compte_id');
    }

    public function releves()
    {
        return $this->hasMany(ReleveLigne::class, 'rapprochement_id')->orderBy('date_operation')->orderBy('id');
    }

    public function estValide(): bool
    {
        return $this->statut === self::VALIDE;
    }
}
