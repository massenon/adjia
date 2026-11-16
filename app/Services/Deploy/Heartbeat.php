<?php

namespace App\Services\Deploy;

use Illuminate\Support\Facades\Cache;

/** Témoin de vie du planificateur : la tâche planifiée « adjia:heartbeat » écrit l'heure, adjia:verifier-production la lit. */
class Heartbeat
{
    public const CLE = 'adjia.heartbeat';

    /** Au-delà de ce délai (secondes), le planificateur est considéré comme arrêté. */
    public const TOLERANCE = 300;

    public function battre(): void
    {
        Cache::forever(self::CLE, now()->timestamp);
    }

    /** Âge du dernier battement en secondes, ou null s'il n'y en a jamais eu. */
    public function age(): ?int
    {
        $dernier = Cache::get(self::CLE);

        return is_numeric($dernier) ? max(0, now()->timestamp - (int) $dernier) : null;
    }
}
