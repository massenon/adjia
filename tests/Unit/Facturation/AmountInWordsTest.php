<?php

namespace Tests\Unit\Facturation;

use PHPUnit\Framework\Attributes\DataProvider;

use App\Support\Facturation\AmountInWords;
use App\Support\Facturation\Decimals;
use App\Support\Facturation\Money;
use PHPUnit\Framework\TestCase;

class AmountInWordsTest extends TestCase
{
    #[DataProvider('montants')]
    public function test_montant_en_lettres(int $montant, string $attendu)
    {
        $this->assertSame($attendu, AmountInWords::francs($montant));
    }

    public static function montants(): array
    {
        return [
            [0, 'zéro franc CFA'],
            [1, 'un franc CFA'],
            [21, 'vingt et un francs CFA'],
            [71, 'soixante et onze francs CFA'],
            [80, 'quatre-vingts francs CFA'],
            [81, 'quatre-vingt-un francs CFA'],
            [91, 'quatre-vingt-onze francs CFA'],
            [100, 'cent francs CFA'],
            [200, 'deux cents francs CFA'],
            [201, 'deux cent un francs CFA'],
            [1000, 'mille francs CFA'],
            [2000, 'deux mille francs CFA'],
            [80000, 'quatre-vingt mille francs CFA'],
            [200000, 'deux cent mille francs CFA'],
            [118000, 'cent dix-huit mille francs CFA'],
            [1250000, 'un million deux cent cinquante mille francs CFA'],
            [2000000, 'deux millions de francs CFA'],
            [3500000, 'trois millions cinq cent mille francs CFA'],
            [1000000000, 'un milliard de francs CFA'],
            [-500, 'moins cinq cents francs CFA'],
        ];
    }

    public function test_format_fcfa_avec_espaces_insecables()
    {
        $this->assertSame("1\u{202F}250\u{202F}000\u{00A0}FCFA", Money::fcfa(1250000));
        $this->assertSame("0\u{00A0}FCFA", Money::fcfa(0));
        $this->assertSame("-2\u{202F}500\u{00A0}FCFA", Money::fcfa(-2500));
    }

    public function test_conversion_de_texte_en_entier_sans_flottant()
    {
        $this->assertSame(12500, Decimals::scaled('12,5', 3));
        $this->assertSame(1801, Decimals::scaled('18.005', 2));   // arrondi au demi supérieur
        $this->assertSame(0, Decimals::scaled('', 2));
        $this->assertSame(-250, Decimals::scaled('-2.5', 2));
        $this->assertSame(1500, Decimals::scaled(1.5, 3));
        $this->assertSame('12.5', Decimals::texte(12500, 3));
        $this->assertSame('18', Decimals::texte(1800, 2));
        $this->assertSame(3, Decimals::diviser('5', '2'));
        $this->assertSame(-3, Decimals::diviser('-5', '2'));
    }
}
