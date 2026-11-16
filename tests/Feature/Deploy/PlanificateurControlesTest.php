<?php

namespace Tests\Feature\Deploy;

use App\Services\Deploy\Controle;
use App\Services\Deploy\Controles\PlanificateurControles;
use App\Services\Deploy\Heartbeat;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;

class PlanificateurControlesTest extends DeployTestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();
        Cache::forget(Heartbeat::CLE);
        parent::tearDown();
    }

    public function test_le_battement_est_planifie_chaque_minute()
    {
        $evenement = collect(app(Schedule::class)->events())->first(function ($e) {
            return strpos($e->command, 'adjia:heartbeat') !== false;
        });

        $this->assertNotNull($evenement);
        $this->assertSame('* * * * *', $evenement->expression);
    }

    public function test_la_commande_ecrit_un_horodatage_en_cache()
    {
        Cache::forget(Heartbeat::CLE);
        Carbon::setTestNow('2026-01-01 10:00:00');
        Artisan::call('adjia:heartbeat');

        $this->assertSame(Carbon::now()->timestamp, Cache::get(Heartbeat::CLE));
    }

    public function test_sans_battement_le_controle_avertit()
    {
        Cache::forget(Heartbeat::CLE);

        $this->assertSame(Controle::AVERTISSEMENT, $this->niveau((new PlanificateurControles())->controles(), 'Tâche planifiée'));
    }

    public function test_un_battement_recent_est_ok_et_un_battement_ancien_avertit()
    {
        Carbon::setTestNow('2026-01-01 10:00:00');
        (new Heartbeat())->battre();
        Carbon::setTestNow('2026-01-01 10:03:00');
        $this->assertSame(Controle::OK, $this->niveau((new PlanificateurControles())->controles(), 'Tâche planifiée'));

        Carbon::setTestNow('2026-01-01 10:06:00');
        $controles = (new PlanificateurControles())->controles();
        $this->assertSame(Controle::AVERTISSEMENT, $this->niveau($controles, 'Tâche planifiée'));
        $this->assertStringContainsString('6 minutes', $this->detail($controles, 'Tâche planifiée'));
    }

    public function test_la_file_d_attente_est_une_information()
    {
        config(['queue.default' => 'sync']);
        $controles = (new PlanificateurControles())->controles();
        $this->assertSame(Controle::INFO, $this->niveau($controles, "File d'attente"));
        $this->assertStringContainsString('sync', $this->detail($controles, "File d'attente"));

        config(['queue.default' => 'database']);
        $this->assertStringContainsString('worker', $this->detail((new PlanificateurControles())->controles(), "File d'attente"));
    }
}
