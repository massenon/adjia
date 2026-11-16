<?php

namespace Tests\Unit\Compta;

use App\Services\Compta\Posters\EcritureAPoster;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

class EcritureAPosterTest extends TestCase
{
    private function modele(): EcritureAPoster
    {
        return new EcritureAPoster('VE', Carbon::create(2026, 3, 1), 'FAC-1', 'Facture', 'fact_document', 1, 'emission');
    }

    public function test_ecart_et_lignes_nulles_ignorees()
    {
        $e = $this->modele()->ligne('4111', 'Client', 118000, 0)->ligne('706', 'Ventes', 0, 100000)->ligne('4431', 'TVA', 0, 18000)->ligne('999', 'Rien', 0, 0);

        $this->assertCount(3, $e->lignes);
        $this->assertSame(0, $e->ecart());
        $this->assertSame([], $e->messages);
    }

    public function test_un_compte_non_configure_produit_un_message_clair()
    {
        $e = $this->modele()->ligne(null, 'TVA', 0, 500, null, 'TVA facturée sur ventes');

        $this->assertStringContainsString('TVA facturée sur ventes', $e->messages[0]);
        $this->assertStringContainsString('Paramètres', $e->messages[0]);
    }

    public function test_le_net_negatif_bascule_au_credit_sans_montant_negatif()
    {
        $e = $this->modele()->net('706', 'Ventes', -2500)->net('709', 'Remises', 700);

        $this->assertSame([0, 2500], [$e->lignes[0]['debit'], $e->lignes[0]['credit']]);
        $this->assertSame([700, 0], [$e->lignes[1]['debit'], $e->lignes[1]['credit']]);
    }
}
