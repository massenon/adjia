<?php

namespace App\Models\Crm;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Interaction extends Model
{
    use HasFactory;

    protected $table = 'crm_interactions';

    public const TYPES = [
        'appel' => 'Appel',
        'whatsapp' => 'WhatsApp',
        'email' => 'E-mail',
        'rdv' => 'Rendez-vous',
        'note' => 'Note',
    ];

    protected $fillable = ['client_id', 'type', 'resume', 'date_interaction', 'auteur_id'];

    protected $casts = ['date_interaction' => 'datetime'];

    public function client()
    {
        return $this->belongsTo(Client::class, 'client_id')->withTrashed();
    }

    public function auteur()
    {
        return $this->belongsTo(User::class, 'auteur_id');
    }
}
