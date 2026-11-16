<?php

namespace App\Policies;

use App\Models\Facturation\Document;
use App\Models\User;

/**
 * Autorisations de la facturation : une permission spatie (facturation-*) ET un état du document compatible.
 * Les routes portent en plus le middleware permission:… (défense en profondeur).
 */
class DocumentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('facturation-list');
    }

    public function view(User $user, Document $document): bool
    {
        return $user->can('facturation-list');
    }

    public function create(User $user): bool
    {
        return $user->can('facturation-create');
    }

    /** Un brouillon seulement : un document émis est immuable. */
    public function update(User $user, Document $document): bool
    {
        return $user->can('facturation-edit') && $document->estBrouillon();
    }

    public function delete(User $user, Document $document): bool
    {
        return $user->can('facturation-delete') && $document->estBrouillon();
    }

    public function issue(User $user, Document $document): bool
    {
        return $user->can('facturation-issue') && $document->estBrouillon();
    }

    /** Envoi par e-mail, relance, lien client : documents déjà émis. */
    public function send(User $user, Document $document): bool
    {
        return $user->can('facturation-issue') && ! $document->estBrouillon();
    }

    /** Accepter, refuser ou marquer expiré un devis envoyé. */
    public function decide(User $user, Document $document): bool
    {
        return $user->can('facturation-issue') && $document->estDevis() && $document->statut === 'envoye';
    }

    public function convert(User $user, Document $document): bool
    {
        return $user->can('facturation-create') && $document->estDevis() && $document->statut === 'accepte';
    }

    public function pay(User $user, Document $document): bool
    {
        return $user->can('facturation-payment') && $document->estFacture() && in_array($document->statut, ['emise', 'partiellement_payee'], true);
    }

    /** Supprimer un paiement saisi par erreur (facture non annulée). */
    public function deletePayment(User $user, Document $document): bool
    {
        return $user->can('facturation-payment') && $document->estFacture() && in_array($document->statut, ['emise', 'partiellement_payee', 'payee'], true);
    }

    public function credit(User $user, Document $document): bool
    {
        return $user->can('facturation-avoir') && $document->estFacture() && in_array($document->statut, ['emise', 'partiellement_payee', 'payee'], true);
    }

    public function export(User $user): bool
    {
        return $user->can('facturation-export');
    }
}
