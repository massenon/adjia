<?php

namespace App\Policies\Caisse;

use App\Models\Caisse\Session;
use App\Models\User;

/** Autorisations sur une session : lecture du rapport, et clôture (permission ET session ouverte). */
class SessionPolicy
{
    public function view(User $user, Session $session): bool
    {
        return $user->can('caisse-rapports') || $session->caissier_id === $user->id;
    }

    public function cloturer(User $user, Session $session): bool
    {
        return $user->can('caisse-cloturer') && $session->estOuverte();
    }

    /** Vendre ou enregistrer un mouvement : seul le caissier de la session ouverte. */
    public function operer(User $user, Session $session): bool
    {
        return $user->can('caisse-vendre') && $session->estOuverte() && $session->caissier_id === $user->id;
    }
}
