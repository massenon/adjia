<?php

namespace App\Models\Stock;

use Illuminate\Database\Eloquent\Model;

/** Unité de stock ou d'achat (feuille, m², mètre, kg, litre, pièce, rouleau). */
class Unite extends Model
{
    protected $table = 'stock_unites';

    protected $guarded = ['id'];

}
