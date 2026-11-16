<?php

namespace App\Models\Stock;

use Illuminate\Database\Eloquent\Model;

/** Ligne de comptage : quantité théorique, comptée et écart. */
class InventaireLigne extends Model
{
    protected $table = 'stock_inventaire_lignes';

    protected $guarded = ['id'];

    public function article()
    {
        return $this->belongsTo(Article::class, 'article_id');
    }
}
