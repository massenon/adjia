<?php

namespace App\Models\Stock;

use Illuminate\Database\Eloquent\Model;

/** Catégorie d'article (acrylique, bois / MDF, LED, vinyle…). */
class Categorie extends Model
{
    protected $table = 'stock_categories';

    protected $guarded = ['id'];

    public function articles()
    {
        return $this->hasMany(Article::class, 'categorie_id');
    }

}
