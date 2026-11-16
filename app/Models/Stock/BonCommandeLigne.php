<?php

namespace App\Models\Stock;

use Illuminate\Database\Eloquent\Model;

/** Ligne d'un bon de commande : quantités en unités d'achat, prix par unité d'achat. */
class BonCommandeLigne extends Model
{
    protected $table = 'stock_bon_commande_lignes';

    protected $guarded = ['id'];

    protected $casts = ['prix_unitaire' => 'integer', 'total_ligne' => 'integer'];

    public function bonCommande()
    {
        return $this->belongsTo(BonCommande::class, 'bon_commande_id');
    }

    public function article()
    {
        return $this->belongsTo(Article::class, 'article_id');
    }

    /** Quantité restant à recevoir, en unités d'achat. */
    public function reste(): string
    {
        return \App\Support\Stock\Qty::sub((string) $this->quantite_commandee, (string) $this->quantite_recue);
    }
}
