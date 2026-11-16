<?php

namespace App\Models\Stock;

use Illuminate\Database\Eloquent\Model;

/** Historique des prix d'achat d'un article chez un fournisseur (une ligne par changement de prix). */
class PrixHistorique extends Model
{
    protected $table = 'stock_prix_historique';

    protected $guarded = ['id'];

    public const UPDATED_AT = null;

    protected $casts = ['prix_unitaire' => 'integer'];
}
