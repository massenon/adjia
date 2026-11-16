<?php

namespace App\Models\Caisse;

use App\Models\Stock\Emplacement;
use Illuminate\Database\Eloquent\Model;

/** Point de vente (Atelier, Boutique) : lié à un emplacement de stock d'où sortent les articles vendus. */
class PointVente extends Model
{
    public const FORMATS = ['80' => 'Ticket 80 mm', '58' => 'Ticket 58 mm'];

    protected $table = 'caisse_points_vente';

    protected $guarded = ['id'];

    protected $casts = ['actif' => 'boolean'];

    public function emplacement()
    {
        return $this->belongsTo(Emplacement::class, 'emplacement_id');
    }

    public function sessions()
    {
        return $this->hasMany(Session::class, 'point_vente_id');
    }

    public function sessionOuverte()
    {
        return $this->hasOne(Session::class, 'point_vente_id')->where('statut', Session::OUVERTE);
    }
}
