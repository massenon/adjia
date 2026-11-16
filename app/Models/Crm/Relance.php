<?php

namespace App\Models\Crm;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Relance extends Model
{
    use HasFactory;

    protected $table = 'crm_relances';

    public const CANAUX = [
        'whatsapp' => 'WhatsApp',
        'appel' => 'Appel',
        'email' => 'E-mail',
    ];

    public const STATUTS = [
        'a_faire' => 'À faire',
        'fait' => 'Fait',
        'annule' => 'Annulé',
    ];

    protected $fillable = ['client_id', 'opportunite_id', 'canal', 'echeance', 'statut', 'message', 'fait_le'];

    protected $casts = ['echeance' => 'datetime', 'fait_le' => 'datetime'];

    public function client()
    {
        return $this->belongsTo(Client::class, 'client_id')->withTrashed();
    }

    public function opportunite()
    {
        return $this->belongsTo(Opportunite::class, 'opportunite_id');
    }

    public function estEnRetard(): bool
    {
        return $this->statut === 'a_faire' && $this->echeance->isPast();
    }

    public function messageEffectif(): string
    {
        return $this->message ?: $this->client->messageModele();
    }
}
