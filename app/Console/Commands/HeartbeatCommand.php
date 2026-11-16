<?php

namespace App\Console\Commands;

use App\Services\Deploy\Heartbeat;
use Illuminate\Console\Command;

class HeartbeatCommand extends Command
{
    protected $signature = 'adjia:heartbeat';

    protected $description = 'Écrit un horodatage en cache : prouve que le planificateur (cron schedule:run) tourne';

    public function handle(Heartbeat $heartbeat): int
    {
        $heartbeat->battre();

        return self::SUCCESS;
    }
}
