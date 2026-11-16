<?php

namespace App\Models\Caisse;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** Journal d'audit de la caisse (remises, retours, clôtures, retraits…). */
class JournalEntry extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'caisse_journal';

    protected $guarded = ['id'];

    public function auteur()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
