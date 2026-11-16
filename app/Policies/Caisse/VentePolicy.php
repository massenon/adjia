<?php

namespace App\Policies\Caisse;

use App\Models\Caisse\Vente;
use App\Models\User;

/** Autorisations sur une vente : consultation/réimpression, et retour (permission ET vente non déjà intégralement retournée). */
class VentePolicy
{
    public function view(User $user, Vente $vente): bool
    {
        return $user->can('caisse-voir');
    }

    public function retourner(User $user, Vente $vente): bool
    {
        return $user->can('caisse-retour') && $vente->document !== null && $vente->etat() !== 'annulee';
    }
}
