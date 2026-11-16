<?php

namespace App\Models\Stock;

use Illuminate\Database\Eloquent\Model;

/** Composant d'une nomenclature : quantité par unité fabriquée et perte en %. */
class NomenclatureLigne extends Model
{
    protected $table = 'stock_nomenclature_lignes';

    protected $guarded = ['id'];

    public function nomenclature()
    {
        return $this->belongsTo(Nomenclature::class, 'nomenclature_id');
    }

    public function composant()
    {
        return $this->belongsTo(Article::class, 'composant_id');
    }
}
