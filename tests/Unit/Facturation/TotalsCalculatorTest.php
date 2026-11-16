<?php

namespace Tests\Unit\Facturation;

use App\Services\Facturation\TotalsCalculator;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class TotalsCalculatorTest extends TestCase
{
    private function calculer(array $lignes, bool $tva = true): array
    {
        return (new TotalsCalculator())->calculer($lignes, $tva);
    }

    private function l(string $q, int $prix, string $remise = '0', string $tva = '18'): array
    {
        return ['quantite' => $q, 'prix_unitaire' => $prix, 'remise' => $remise, 'tva_taux' => $tva];
    }

    public function test_ligne_simple_avec_tva()
    {
        $r = $this->calculer([$this->l('2', 1000)]);
        $this->assertSame(2000, $r['total_ht']);
        $this->assertSame(360, $r['total_tva']);
        $this->assertSame(2360, $r['total_ttc']);
        $this->assertSame(0, $r['remise_total']);
    }

    public function test_remise_en_pourcentage()
    {
        $r = $this->calculer([$this->l('3', 1500, '10')]);
        $this->assertSame(4500, $r['sous_total_brut']);
        $this->assertSame(4050, $r['total_ht']);
        $this->assertSame(450, $r['remise_total']);
        $this->assertSame(729, $r['total_tva']);
        $this->assertSame(4779, $r['total_ttc']);
    }

    public function test_arrondi_au_demi_superieur_sur_la_tva()
    {
        $this->assertSame(1, $this->calculer([$this->l('1', 5, '0', '10')])['total_tva']); // 0,5 -> 1
        $this->assertSame(1, $this->calculer([$this->l('1', 4, '0', '12.5')])['total_tva']); // 0,5 -> 1
        $this->assertSame(0, $this->calculer([$this->l('1', 2, '0', '10')])['total_tva']); // 0,2 -> 0
    }

    public function test_quantite_decimale_arrondie_au_franc()
    {
        $this->assertSame(2503, $this->calculer([$this->l('2,5', 1001)], false)['total_ht']); // 2502,5 -> 2503
        $this->assertSame(1, $this->calculer([$this->l('0.001', 500)], false)['total_ht']); // 0,5 -> 1
    }

    public function test_la_tva_est_arrondie_une_fois_par_taux_et_non_par_ligne()
    {
        $r = $this->calculer([$this->l('1', 5, '0', '10'), $this->l('1', 5, '0', '10'), $this->l('1', 5, '0', '10')]);
        $this->assertSame(15, $r['total_ht']);
        $this->assertSame(2, $r['total_tva']); // 15 x 10 % = 1,5 -> 2 (par ligne : 3 x 1 = 3)
        $this->assertSame(17, $r['total_ttc']);
    }

    public function test_plusieurs_taux_sont_ventiles()
    {
        $r = $this->calculer([$this->l('1', 100, '0', '18'), $this->l('1', 100, '0', '0'), $this->l('1', 200, '0', '5.5')]);
        $this->assertSame(400, $r['total_ht']);
        $this->assertSame(['0', '5.5', '18'], array_map('strval', array_keys($r['tva'])));
        $this->assertSame(['base' => 200, 'montant' => 11], $r['tva']['5.5']);
        $this->assertSame(18 + 11, $r['total_tva']);
    }

    public function test_sans_tva_tous_les_taux_valent_zero()
    {
        $r = $this->calculer([$this->l('1', 1000, '0', '18')], false);
        $this->assertSame(0, $r['total_tva']);
        $this->assertSame(1000, $r['total_ttc']);
        $this->assertSame('0', $r['lignes'][0]['tva_taux']);
    }

    public function test_remise_totale_et_ligne_gratuite()
    {
        $this->assertSame(0, $this->calculer([$this->l('4', 2500, '100')])['total_ttc']);
        $this->assertSame(0, $this->calculer([$this->l('1', 0)])['total_ttc']);
    }

    public function test_ligne_negative_pour_une_reduction()
    {
        $r = $this->calculer([$this->l('1', 10000, '0', '0'), $this->l('1', -2500, '0', '0')]);
        $this->assertSame(7500, $r['total_ht']);
        $this->assertSame(-2500, $r['lignes'][1]['total_ht']);
        $this->assertSame(-2, $this->calculer([$this->l('0.5', -3, '0', '0')], false)['total_ht']); // -1,5 -> -2 (symétrique)
    }

    public function test_aucune_ligne()
    {
        $r = $this->calculer([]);
        $this->assertSame(0, $r['total_ttc']);
        $this->assertSame([], $r['tva']);
    }

    public function test_tres_gros_montants_sans_depassement_d_entier()
    {
        $r = $this->calculer([$this->l('999999.999', TotalsCalculator::PRIX_MAX, '0', '0')], false);
        $this->assertSame(bcdiv(bcmul('999999999', (string) TotalsCalculator::PRIX_MAX), '1000', 0), (string) $r['total_ht']);
    }

    public function test_valeurs_hors_limites_refusees()
    {
        foreach ([[$this->l('1', 100, '101')], [$this->l('1', 100, '0', '100.01')], [$this->l('1000001', 1)], [$this->l('-1', 100)]] as $lignes) {
            try {
                $this->calculer($lignes);
                $this->fail('Une exception était attendue.');
            } catch (InvalidArgumentException $e) {
                $this->assertStringContainsString('Ligne 1', $e->getMessage());
            }
        }
    }

    public function test_texte_non_numerique_refuse()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->calculer([$this->l('abc', 100)]);
    }
}
