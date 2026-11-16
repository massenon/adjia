<?php

namespace App\Models\Stock;

use Illuminate\Database\Eloquent\Model;

/** Lieu de stockage (atelier, magasin…). */
class Emplacement extends Model
{
    protected $table = 'stock_emplacements';

    protected $guarded = ['id'];

    protected $casts = ['par_defaut' => 'boolean', 'actif' => 'boolean'];
}
