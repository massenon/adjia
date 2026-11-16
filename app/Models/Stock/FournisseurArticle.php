<?php

namespace App\Models\Stock;

use Illuminate\Database\Eloquent\Model;

/** Prix d'achat d'un article chez un fournisseur (par unité d'achat, en FCFA entiers). */
class FournisseurArticle extends Model
{
    protected $table = 'stock_fournisseur_articles';

    protected $guarded = ['id'];

    protected $casts = ['prix_unitaire' => 'integer', 'prefere' => 'boolean', 'actif' => 'boolean', 'valide_jusqu_au' => 'date'];

    public function article()
    {
        return $this->belongsTo(Article::class, 'article_id');
    }

    public function fournisseur()
    {
        return $this->belongsTo(Fournisseur::class, 'fournisseur_id');
    }

    public function historique()
    {
        return $this->hasMany(PrixHistorique::class, 'fournisseur_article_id')->latest('id');
    }

    public function estExpire(): bool
    {
        return $this->valide_jusqu_au !== null && $this->valide_jusqu_au->lt(today());
    }
}
