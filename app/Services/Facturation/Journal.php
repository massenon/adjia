<?php

namespace App\Services\Facturation;

use App\Models\Facturation\Document;
use App\Models\Facturation\JournalEntry;
use Illuminate\Support\Str;

/** Journal d'audit : qui a fait quoi, et quand, sur un document. */
class Journal
{
    /** @param string|null $acteur libellé de l'acteur quand il n'y a pas d'utilisateur (ex. « Client ») */
    public function noter(Document $document, string $action, ?string $details = null, ?int $userId = null, ?string $acteur = null): JournalEntry
    {
        return JournalEntry::create([
            'document_id' => $document->id,
            'user_id' => $userId,
            'acteur' => $acteur,
            'action' => $action,
            'details' => $details !== null ? Str::limit($details, 480, '…') : null,
        ]);
    }
}
