<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FormationSession extends Model
{
    public const STATUTS = ['ouverte' => 'Ouverte', 'complete' => 'Complète', 'annulee' => 'Annulée'];

    protected $guarded = [];

    protected $casts = ['date_debut' => 'date', 'places' => 'integer'];

    public function formation()
    {
        return $this->belongsTo(Formation::class);
    }
}
