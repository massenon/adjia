<?php

namespace App\Models\Stock;

use Illuminate\Database\Eloquent\Model;

/** Quantité d'un article dans un emplacement. Modifié uniquement par StockLevelRepository. */
class Niveau extends Model
{
    protected $table = 'stock_niveaux';

    protected $guarded = ['id'];

    public function article()
    {
        return $this->belongsTo(Article::class, 'article_id');
    }

    public function emplacement()
    {
        return $this->belongsTo(Emplacement::class, 'emplacement_id');
    }
}
