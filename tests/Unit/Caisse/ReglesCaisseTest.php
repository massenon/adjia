<?php

namespace Tests\Unit\Caisse;

use App\Models\Caisse\Mouvement;
use App\Models\Facturation\Paiement;
use App\Services\Caisse\CaisseSettings;
use App\Services\Caisse\SyncService;
use PHPUnit\Framework\TestCase;

/** Règles statiques de la caisse, sans base de données. */
class ReglesCaisseTest extends TestCase
{
    public function test_chaque_mode_d_encaissement_existe_dans_facturation_et_seules_les_especes_rendent_la_monnaie(): void
    {
        foreach (CaisseSettings::MODES as $code => $regles) {
            $this->assertArrayHasKey($code, Paiement::MODES, "Mode $code inconnu de la facturation");
        }
        $this->assertSame(['especes'], array_keys(array_filter(CaisseSettings::MODES, fn ($m) => $m['rendu'])));
        $this->assertFalse(CaisseSettings::MODES['especes']['reference']);
        $this->assertTrue(CaisseSettings::MODES['mobile_money']['reference']);
        $this->assertArrayNotHasKey('fedapay', CaisseSettings::MODES);            // pas de passerelle en ligne en caisse
        $this->assertArrayNotHasKey('kkiapay', CaisseSettings::MODES);
    }

    public function test_le_sens_des_mouvements_de_caisse(): void
    {
        $this->assertSame(1, Mouvement::TYPES[Mouvement::DEPOT][1]);
        foreach ([Mouvement::RETRAIT, Mouvement::DEPENSE, Mouvement::RETOUR] as $type) {
            $this->assertSame(-1, Mouvement::TYPES[$type][1]);
        }
        $this->assertNotContains(Mouvement::RETOUR, Mouvement::MANUELS);          // un remboursement ne se saisit pas à la main
    }

    public function test_le_lot_de_synchronisation_est_borne(): void
    {
        $this->assertSame(50, SyncService::LOT_MAX);
    }
}
