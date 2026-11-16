<?php

namespace App\Models\Stock;

use Illuminate\Database\Eloquent\Model;

/** Matière consommée par un ordre de fabrication validé (quantité et coût au moment de la sortie). */
class OrdreFabricationLigne extends Model
{
    protected $table = 'stock_ordre_fabrication_lignes';

    protected $guarded = ['id'];

    protected $casts = ['cout_unitaire' => 'integer'];

    public function composant()
    {
        return $this->belongsTo(Article::class, 'composant_id');
    }
}
