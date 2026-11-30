<?php

namespace App\Models\Facturation;

use App\Exceptions\Facturation\DocumentImmuableException;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** Entrée du journal d'audit (qui, quoi, quand). Jamais modifiée ni supprimée. */
class JournalEntry extends Model
{
    public const ACTIONS = [
        'creation' => 'Création', 'modification' => 'Modification', 'emission' => 'Émission', 'envoi' => 'Envoi par e-mail',
        'consultation' => 'Consultation par le client', 'acceptation' => 'Acceptation', 'refus' => 'Refus', 'expiration' => 'Expiration',
        'conversion' => 'Conversion', 'duplication' => 'Duplication', 'paiement' => 'Paiement enregistré',
        'paiement_supprime' => 'Paiement supprimé', 'avoir' => 'Avoir sur facture pro forma', 'relance' => 'Relance', 'statut' => 'Changement de statut',
    ];

    public $timestamps = false;

    protected $table = 'fact_journal';

    protected $guarded = ['id'];

    protected $casts = ['created_at' => 'datetime'];

    protected static function booted(): void
    {
        static::updating(fn () => throw new DocumentImmuableException('Le journal d’audit est en lecture seule.'));
        static::deleting(fn () => throw new DocumentImmuableException('Le journal d’audit est en lecture seule.'));
    }

    public function auteur()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function libelleAction(): string
    {
        return self::ACTIONS[$this->action] ?? $this->action;
    }
}
