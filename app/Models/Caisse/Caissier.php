<?php

namespace App\Models\Caisse;

use Illuminate\Database\Eloquent\Model;

/** Code PIN d'un caissier (haché) avec compteur d'essais : verrouille l'écran de caisse, ne remplace pas le mot de passe. */
class Caissier extends Model
{
    protected $table = 'caisse_caissiers';

    protected $guarded = ['id'];

    protected $hidden = ['pin_hash'];

    protected $casts = ['verrouille_jusqu' => 'datetime'];
}
