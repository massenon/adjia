<?php

namespace App\Models\Compta;

use Illuminate\Database\Eloquent\Model;

class Journal extends Model
{
    /** Journaux créés par défaut (code => [libellé, type]). */
    public const DEFAUTS = [
        'VE' => ['Journal des ventes', 'vente'],
        'AC' => ['Journal des achats', 'achat'],
        'BQ' => ['Journal de banque', 'banque'],
        'CA' => ['Journal de caisse', 'caisse'],
        'MM' => ['Journal Mobile Money', 'mobile_money'],
        'OD' => ['Opérations diverses', 'od'],
        'AN' => ['À-nouveaux', 'a_nouveau'],
    ];

    protected $table = 'compta_journaux';

    protected $guarded = ['id'];

    protected $casts = ['actif' => 'boolean'];

    public function ecritures()
    {
        return $this->hasMany(Ecriture::class, 'journal_id');
    }
}
