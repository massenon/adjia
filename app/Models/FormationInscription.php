<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Demande d'inscription à une formation (rattachée au client et à l'opportunité du CRM). */
class FormationInscription extends Model
{
    protected $guarded = [];

    public function formation()
    {
        return $this->belongsTo(Formation::class);
    }

    public function session()
    {
        return $this->belongsTo(FormationSession::class, 'formation_session_id');
    }
}
