<?php

namespace Tests\Unit\Compta;

use PHPUnit\Framework\Attributes\DataProvider;

use App\Services\Compta\JournalEntryService;
use App\Services\Compta\LetteringService;
use PHPUnit\Framework\TestCase;

class LettreEtEquilibreTest extends TestCase
{
    #[DataProvider('lettres')]
    public function test_les_lettres_de_lettrage_se_suivent_comme_dans_un_tableur(int $rang, string $attendu)
    {
        $this->assertSame($attendu, LetteringService::lettre($rang));
    }

    public static function lettres(): array
    {
        return [[0, 'A'], [1, 'B'], [25, 'Z'], [26, 'AA'], [27, 'AB'], [51, 'AZ'], [52, 'BA'], [701, 'ZZ'], [702, 'AAA']];
    }

    public function test_equilibre_d_un_jeu_de_lignes_en_entiers()
    {
        $this->assertSame(['debit' => 100, 'credit' => 100, 'ecart' => 0, 'equilibree' => true], JournalEntryService::equilibre([['debit' => 60], ['debit' => 40], ['credit' => 100]]));
        $this->assertSame(['debit' => 100, 'credit' => 99, 'ecart' => 1, 'equilibree' => false], JournalEntryService::equilibre([['debit' => 100], ['credit' => 99]]));
        $this->assertFalse(JournalEntryService::equilibre([])['equilibree'], 'Une écriture vide n’est pas équilibrée.');
    }
}
