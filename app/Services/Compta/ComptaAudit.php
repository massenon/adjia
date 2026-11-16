<?php

namespace App\Services\Compta;

use App\Models\Compta\AuditEntry;
use Illuminate\Support\Str;

/** Journal d'audit de la comptabilité (création, validation, extourne, verrouillage, clôture, réglages…). */
class ComptaAudit
{
    public function noter(string $action, ?string $cibleType, ?int $cibleId, ?string $details = null, ?int $userId = null): AuditEntry
    {
        return AuditEntry::create([
            'user_id' => $userId,
            'action' => $action,
            'cible_type' => $cibleType,
            'cible_id' => $cibleId,
            'details' => $details !== null ? Str::limit($details, 480, '…') : null,
        ]);
    }
}
