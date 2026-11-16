<?php

namespace App\Policies\Stock;

use App\Models\Stock\BonCommande;
use App\Models\User;

/** Permission achats-* ET état du bon compatible (un bon émis n'est plus modifiable). */
class BonCommandePolicy
{
    public function update(User $user, BonCommande $bon): bool
    {
        return $user->can('achats-edit') && $bon->estBrouillon();
    }

    public function delete(User $user, BonCommande $bon): bool
    {
        return $user->can('achats-delete') && $bon->estBrouillon();
    }

    public function issue(User $user, BonCommande $bon): bool
    {
        return $user->can('achats-send') && $bon->estBrouillon();
    }

    /** Envoi par e-mail, WhatsApp, PDF définitif : bon déjà émis et non annulé. */
    public function send(User $user, BonCommande $bon): bool
    {
        return $user->can('achats-send') && $bon->numero !== null && $bon->statut !== BonCommande::ANNULE;
    }

    public function receive(User $user, BonCommande $bon): bool
    {
        return $user->can('achats-receive') && $bon->estAttendu();
    }

    public function cancel(User $user, BonCommande $bon): bool
    {
        return $user->can('achats-edit') && in_array($bon->statut, [BonCommande::BROUILLON, BonCommande::ENVOYE], true);
    }
}
