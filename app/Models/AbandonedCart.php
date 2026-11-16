<?php

namespace App\Models;

use App\Models\Admin\Order;
use Illuminate\Database\Eloquent\Model;

/**
 * Panier dont le client a consenti à être relancé. L'instantané (`items`) est écrit côté serveur
 * à partir du panier de la session, jamais à partir de données envoyées par le navigateur.
 */
class AbandonedCart extends Model
{
    public const STATUS_ACTIVE = 'active';
    public const STATUS_RECOVERED = 'recovered';
    public const STATUS_UNSUBSCRIBED = 'unsubscribed';
    public const STATUS_EXPIRED = 'expired';

    /** Nombre maximal d'e-mails par panier. */
    public const MAX_EMAILS = 3;

    protected $guarded = [];

    protected $casts = [
        'items' => 'array',
        'total' => 'float',
        'consent_at' => 'datetime',
        'last_email_at' => 'datetime',
        'last_activity_at' => 'datetime',
        'recovered_at' => 'datetime',
        'unsubscribed_at' => 'datetime',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    /** Prénom (ou premier mot du nom) pour l'accroche des e-mails. */
    public function firstName(): string
    {
        return trim(explode(' ', trim((string) $this->name))[0]);
    }
}
