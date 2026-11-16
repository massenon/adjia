<?php

namespace App\Models\Compta;

use Illuminate\Database\Eloquent\Model;

/** Lettre commune à des lignes d'un même compte et d'un même tiers dont la somme est nulle (facture et règlements). */
class Lettrage extends Model
{
    protected $table = 'compta_lettrages';

    protected $guarded = ['id'];

    public function compte()
    {
        return $this->belongsTo(Compte::class, 'compte_id');
    }

    public function lignes()
    {
        return $this->hasMany(Ligne::class, 'lettrage_id');
    }
}
