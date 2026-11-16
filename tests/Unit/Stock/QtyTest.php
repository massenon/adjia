<?php

namespace Tests\Unit\Stock;

use App\Services\Stock\ValuationService;
use App\Support\Stock\Qty;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class QtyTest extends TestCase
{
    public function test_les_quantites_sont_normalisees_en_decimal_fixe(): void
    {
        $this->assertSame('12.500', Qty::norm('12,5'));
        $this->assertSame('3.000', Qty::norm(3));
        $this->assertSame('0.125', Qty::norm('0.1249'.'9'));
        $this->assertSame('-2.500', Qty::norm('-2,5'));
    }

    public function test_une_valeur_non_numerique_est_refusee(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Qty::norm('12abc');
    }

    public function test_pas_d_erreur_d_arrondi_flottant(): void
    {
        $this->assertSame('0.300', Qty::add('0.100', '0.200'));
        $this->assertSame('0.275', Qty::mul('0.250', '1.100'));
        $this->assertSame('3.333', Qty::div('10', '3'));
    }

    public function test_valeur_en_fcfa_entiers_arrondie_au_demi_superieur(): void
    {
        $this->assertSame(1500, Qty::valeur('0.500', 3000));
        $this->assertSame(3, Qty::valeur('0.500', 5));
        $this->assertSame(-3, Qty::valeur('-0.500', 5));
    }

    public function test_cmp_pondere_et_arrondi_au_franc(): void
    {
        $v = new ValuationService();
        // 10 à 1000, puis 5 à 1600 : (10 000 + 8 000) / 15 = 1200.
        $this->assertSame(1200, $v->nouveauCmp(1000, '10.000', '5.000', 1600));
        // 3 à 100 puis 1 à 101 : 401 / 4 = 100,25 donc 100 ; 2 à 100 puis 1 à 101 : 301 / 3 = 100,33 donc 100 ; (1 à 100, 1 à 101) : 100,5 donc 101.
        $this->assertSame(101, $v->nouveauCmp(100, '1.000', '1.000', 101));
        // Aucun stock avant : le coût de l'entrée devient la référence.
        $this->assertSame(750, $v->nouveauCmp(1000, '0.000', '4.000', 750));
        $this->assertSame(750, $v->nouveauCmp(1000, '-2.000', '4.000', 750));
    }

    public function test_format_francais(): void
    {
        $this->assertSame('12,5', Qty::format('12.500'));
        $this->assertSame('3', Qty::format('3.000'));
        $this->assertSame('0', Qty::format('0.000'));
    }
}
