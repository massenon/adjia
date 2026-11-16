<?php

namespace App\Models\Compta;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** Journal d'audit de la comptabilité : qui a fait quoi, et quand. Append-only. */
class AuditEntry extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'compta_audit';

    protected $guarded = ['id'];

    public function utilisateur()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
