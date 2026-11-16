<?php

namespace App\Models;

use App\Models\Crm\Client;
use Illuminate\Database\Eloquent\Model;

/** Demande de devis reçue par la modale du site (pièce jointe éventuelle stockée hors du dossier public). */
class DevisDemande extends Model
{
    protected $table = 'devis_demandes';

    protected $guarded = [];

    public function client()
    {
        return $this->belongsTo(Client::class, 'client_id')->withTrashed();
    }
}
