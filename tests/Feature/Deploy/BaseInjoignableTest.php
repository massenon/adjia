<?php

namespace Tests\Feature\Deploy;

use App\Services\Deploy\Controle;
use App\Services\Deploy\Controles\BaseDeDonneesControles;
use App\Services\Deploy\Controles\ReferenceControles;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Base injoignable simulée par un port fermé : aucune transaction ici (la connexion est purgée). */
class BaseInjoignableTest extends TestCase
{
    private $port;

    protected function setUp(): void
    {
        parent::setUp();
        $this->port = config('database.connections.mysql.port');
        config(['database.connections.mysql.port' => 1, 'database.connections.mysql.host' => '127.0.0.1']);
        DB::purge('mysql');
    }

    protected function tearDown(): void
    {
        config(['database.connections.mysql.port' => $this->port]);
        DB::purge('mysql');
        parent::tearDown();
    }

    public function test_une_base_injoignable_est_bloquante_sans_divulguer_d_identifiants()
    {
        $controles = (new BaseDeDonneesControles())->controles();

        $this->assertCount(1, $controles);
        $this->assertSame(Controle::BLOQUANT, $controles[0]->niveau);
        $this->assertStringNotContainsString((string) config('database.connections.mysql.password') ?: 'sans-mot-de-passe', $controles[0]->detail . $controles[0]->libelle);
    }

    public function test_les_controles_dependants_de_la_base_ne_plantent_pas()
    {
        $controles = (new ReferenceControles())->controles();

        $this->assertCount(1, $controles);
        $this->assertSame(Controle::BLOQUANT, $controles[0]->niveau);
    }
}
