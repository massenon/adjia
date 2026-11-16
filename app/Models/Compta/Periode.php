<?php

namespace App\Models\Compta;

use Illuminate\Database\Eloquent\Model;

/** Période mensuelle d'un exercice ; verrouillée, elle n'accepte plus aucune écriture. */
class Periode extends Model
{
    protected $table = 'compta_periodes';

    protected $guarded = ['id'];

    protected $casts = ['date_debut' => 'date', 'date_fin' => 'date', 'verrouillee' => 'boolean', 'verrouillee_le' => 'datetime'];

    public function exercice()
    {
        return $this->belongsTo(Exercice::class, 'exercice_id');
    }
}
