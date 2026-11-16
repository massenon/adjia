<?php

namespace App\Policies\Stock;

use App\Models\Stock\OrdreFabrication;
use App\Models\User;

class OrdreFabricationPolicy
{
    /** Valider ou annuler : seulement un brouillon. */
    public function update(User $user, OrdreFabrication $ordre): bool
    {
        return $user->can('stock-manufacturing') && $ordre->estBrouillon();
    }
}
