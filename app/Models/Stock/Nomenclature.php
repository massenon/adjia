<?php

namespace App\Models\Stock;

use Illuminate\Database\Eloquent\Model;

/** Nomenclature de fabrication (BOM) : matières et quantités nécessaires pour UNE unité de produit fini. */
class Nomenclature extends Model
{
    protected $table = 'stock_nomenclatures';

    protected $guarded = ['id'];

    protected $casts = ['actif' => 'boolean'];

    public function article()
    {
        return $this->belongsTo(Article::class, 'article_id');
    }

    public function lignes()
    {
        return $this->hasMany(NomenclatureLigne::class, 'nomenclature_id')->orderBy('id');
    }
}
