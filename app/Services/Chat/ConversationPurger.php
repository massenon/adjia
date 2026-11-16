<?php

namespace App\Services\Chat;

use App\Models\Chat\ChatConversation;

/**
 * Conservation limitée : les conversations inactives depuis plus de N jours (paramètre, 90 par défaut) sont supprimées
 * avec leurs messages. Les conversations « ouvertes » sans activité depuis 24 h passent en « abandonnées ».
 */
class ConversationPurger
{
    public function __construct(private ChatSettings $reglages)
    {
    }

    /** @return array{abandonnees: int, supprimees: int} */
    public function purger(?int $jours = null): array
    {
        $jours = max(1, $jours ?? (int) $this->reglages->get('retention_jours'));

        $abandonnees = ChatConversation::where('statut', 'ouverte')->where('derniere_activite_at', '<', now()->subDay())->update(['statut' => 'abandonnee']);
        $supprimees = ChatConversation::where('derniere_activite_at', '<', now()->subDays($jours))->delete();

        return ['abandonnees' => $abandonnees, 'supprimees' => $supprimees];
    }
}
