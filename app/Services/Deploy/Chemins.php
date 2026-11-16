<?php

namespace App\Services\Deploy;

/** Dossiers inspectés par les contrôles (remplaçables dans les tests pour simuler un serveur). */
class Chemins
{
    /** @var string */
    public $base;
    /** @var string */
    public $public;
    /** @var string */
    public $storage;
    /** @var string */
    public $bootstrapCache;

    public function __construct(?string $base = null, ?string $public = null, ?string $storage = null, ?string $bootstrapCache = null)
    {
        $this->base = $base ?? base_path();
        $this->public = $public ?? public_path();
        $this->storage = $storage ?? storage_path();
        $this->bootstrapCache = $bootstrapCache ?? app()->bootstrapPath('cache');
    }
}
