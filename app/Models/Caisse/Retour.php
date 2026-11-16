<?php

namespace App\Models\Caisse;

use App\Models\Facturation\Document;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** Retour d'une vente : avoir émis, remise en stock et remboursement comptabilisé dans la session ouverte. */
class Retour extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'caisse_retours';

    protected $guarded = ['id'];

    protected $casts = ['montant' => 'integer', 'remis_en_stock' => 'boolean', 'avertissements' => 'array'];

    public function vente()
    {
        return $this->belongsTo(Vente::class, 'vente_id');
    }

    public function avoir()
    {
        return $this->belongsTo(Document::class, 'avoir_id');
    }

    public function auteur()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
