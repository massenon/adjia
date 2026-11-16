<?php

namespace App\Services\Caisse;

use App\Models\Caisse\JournalEntry;
use Illuminate\Support\Str;

/** Journal d'audit des actions sensibles de la caisse (remise, retour, clôture, retrait, dépense, PIN). */
class Audit
{
    public function noter(string $action, ?string $cibleType = null, ?int $cibleId = null, ?string $details = null, ?int $userId = null): JournalEntry
    {
        return JournalEntry::create([
            'user_id' => $userId,
            'action' => $action,
            'cible_type' => $cibleType,
            'cible_id' => $cibleId,
            'details' => $details !== null ? Str::limit($details, 480, '…') : null,
        ]);
    }
}
