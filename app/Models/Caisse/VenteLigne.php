<?php

namespace App\Models\Caisse;

use Illuminate\Database\Eloquent\Model;

class VenteLigne extends Model
{
    protected $table = 'caisse_vente_lignes';

    protected $guarded = ['id'];

    protected $casts = ['libre' => 'boolean', 'suivi' => 'boolean', 'prix_unitaire' => 'integer', 'total_ht' => 'integer'];

    public function vente()
    {
        return $this->belongsTo(Vente::class, 'vente_id');
    }
}
