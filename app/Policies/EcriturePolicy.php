<?php

namespace App\Policies;

use App\Models\Compta\Ecriture;
use App\Models\User;

/**
 * Autorisations de la comptabilité : une permission spatie (compta-*) ET un état de l'écriture compatible
 * (un brouillon se modifie, une écriture validée ne s'extourne qu'une fois). Les routes portent aussi le middleware permission:….
 */
class EcriturePolicy
{
    public function view(User $user, Ecriture $ecriture): bool
    {
        return $user->can('compta-voir');
    }

    public function create(User $user): bool
    {
        return $user->can('compta-saisir');
    }

    public function update(User $user, Ecriture $ecriture): bool
    {
        return $user->can('compta-saisir') && $ecriture->estBrouillon();
    }

    public function delete(User $user, Ecriture $ecriture): bool
    {
        return $user->can('compta-saisir') && $ecriture->estBrouillon();
    }

    public function validate(User $user, Ecriture $ecriture): bool
    {
        return $user->can('compta-valider') && $ecriture->estBrouillon();
    }

    public function reverse(User $user, Ecriture $ecriture): bool
    {
        return $user->can('compta-valider') && $ecriture->estValidee() && $ecriture->extourne_de_id === null && $ecriture->nature === Ecriture::NORMALE
            && ! Ecriture::where('extourne_de_id', $ecriture->id)->exists();
    }
}
