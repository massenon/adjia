<?php

namespace App\Models\Stock;

use Illuminate\Database\Eloquent\Model;

/** Dernière notification envoyée pour une alerte (clé « article:12 », « prix:5 », « bc:3 »). */
class Alerte extends Model
{
    protected $table = 'stock_alertes';

    protected $guarded = ['id'];

    protected $casts = ['notifie_le' => 'date'];
}
