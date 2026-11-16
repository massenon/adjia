<?php

namespace App\Models\Compta;

use Illuminate\Database\Eloquent\Model;

/** Ligne d'un relevé bancaire importé (montant signé : positif = entrée d'argent). */
class ReleveLigne extends Model
{
    protected $table = 'compta_releve_lignes';

    protected $guarded = ['id'];

    protected $casts = ['date_operation' => 'date', 'montant' => 'integer'];

    public function ligne()
    {
        return $this->belongsTo(Ligne::class, 'ligne_id');
    }
}
