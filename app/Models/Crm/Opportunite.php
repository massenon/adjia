<?php

namespace App\Models\Crm;

use App\Models\Admin\Order;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Opportunite extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'crm_opportunites';

    public const ETAPES = [
        'nouveau' => 'Nouveau',
        'devis_envoye' => 'Devis envoyé',
        'negociation' => 'Négociation',
        'gagne' => 'Gagné',
        'perdu' => 'Perdu',
    ];

    /** Probabilité appliquée par défaut à chaque étape. */
    public const PROBABILITES = [
        'nouveau' => 20,
        'devis_envoye' => 40,
        'negociation' => 70,
        'gagne' => 100,
        'perdu' => 0,
    ];

    /** Étapes encore ouvertes (comptées dans le pipeline). */
    public const ETAPES_OUVERTES = ['nouveau', 'devis_envoye', 'negociation'];

    protected $fillable = ['client_id', 'titre', 'montant', 'etape', 'probabilite', 'date_cloture_prevue', 'cloture_le', 'order_id'];

    protected $casts = [
        'montant' => 'integer',
        'probabilite' => 'integer',
        'date_cloture_prevue' => 'date',
        'cloture_le' => 'datetime',
    ];

    public function client()
    {
        return $this->belongsTo(Client::class, 'client_id')->withTrashed();
    }

    public function commande()
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function relances()
    {
        return $this->hasMany(Relance::class, 'opportunite_id');
    }
}
