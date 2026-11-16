<?php

namespace App\Policies\Stock;

use App\Models\Stock\Inventaire;
use App\Models\User;

class InventairePolicy
{
    /** Saisir, valider ou annuler : seulement tant que la session est en cours. */
    public function update(User $user, Inventaire $inventaire): bool
    {
        return $user->can('stock-inventory') && $inventaire->estEnCours();
    }
}
