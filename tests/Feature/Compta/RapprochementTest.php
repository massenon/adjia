<?php

namespace Tests\Feature\Compta;

use App\Exceptions\Compta\ComptaException;
use App\Models\Compta\Compte;
use App\Models\Compta\Ligne;
use App\Models\Compta\ReleveLigne;
use App\Services\Compta\BankReconciliationService;

class RapprochementTest extends ComptaTestCase
{
    private function service(): BankReconciliationService
    {
        return app(BankReconciliationService::class);
    }

    private function rapprochement(int $solde = 118000)
    {
        return $this->service()->creer(Compte::where('code', '521')->firstOrFail(), today()->toDateString(), $solde, null, null);
    }

    private function fichier(string $contenu): string
    {
        $chemin = tempnam(sys_get_temp_dir(), 'releve');
        file_put_contents($chemin, $contenu);

        return $chemin;
    }

    public function test_ecart_non_nul_tant_que_les_lignes_ne_sont_pas_pointees_puis_validation()
    {
        $this->payerFacture($this->factureComptable(), 118000, 'virement');
        $r = $this->rapprochement();

        $situation = $this->service()->situation($r);
        $this->assertSame(118000, $situation['solde_comptable']);
        $this->assertSame(118000, $situation['ecart']);
        try {
            $this->service()->valider($r, null);
            $this->fail('Validation avec écart.');
        } catch (ComptaException $e) {
            $this->assertStringContainsString('écart', $e->getMessage());
        }

        $ids = $situation['lignes_non_pointees']->pluck('id')->all();
        $this->assertSame(1, $this->service()->pointer($r, $ids, null));
        $this->assertSame(0, $this->service()->situation($r)['ecart']);
        $this->assertTrue($this->service()->valider($r, null)->estValide());
    }

    public function test_un_releve_different_du_comptable_laisse_un_ecart()
    {
        $this->payerFacture($this->factureComptable(), 118000, 'virement');
        $r = $this->rapprochement(115500); // la banque a prélevé 2 500 de frais non comptabilisés
        $this->service()->pointer($r, $this->service()->situation($r)['lignes_non_pointees']->pluck('id')->all(), null);

        $this->assertSame(-2500, $this->service()->situation($r)['ecart']);
    }

    public function test_import_du_releve_csv_avec_lignes_invalides_signalees()
    {
        $this->payerFacture($this->factureComptable(), 118000, 'virement');
        $r = $this->rapprochement();
        $csv = "Date;Libellé;Débit;Crédit;Référence\r\n" . today()->format('d/m/Y') . ";Virement client;;118000;VIR-1\r\n" . today()->format('Y-m-d') . ";Frais de tenue de compte;2 500;;\r\n31/02/2026;Date impossible;;100;\r\n" . today()->format('d/m/Y') . ";Montant décimal;12,50;;\r\n";

        $resultat = $this->service()->importer($r, $this->fichier("\xEF\xBB\xBF" . $csv), null);

        $this->assertSame(2, $resultat['importees']);
        $this->assertCount(2, $resultat['erreurs']);
        $this->assertSame([118000, -2500], ReleveLigne::orderBy('id')->pluck('montant')->all());
    }

    public function test_pointage_automatique_par_montant_exact()
    {
        $this->payerFacture($this->factureComptable(), 118000, 'virement');
        $r = $this->rapprochement();
        $this->service()->importer($r, $this->fichier("Date;Libellé;Débit;Crédit;Référence\r\n" . today()->format('d/m/Y') . ";Virement;;118000;\r\n"), null);

        $this->assertSame(1, $this->service()->proposerEtPointer($r, null));
        $this->assertSame(0, $this->service()->situation($r)['ecart']);
        $this->assertNotNull(ReleveLigne::first()->ligne_id);
    }

    public function test_on_ne_pointe_pas_une_ligne_d_un_autre_compte_et_un_rapprochement_valide_est_fige()
    {
        $this->payerFacture($this->factureComptable(), 118000, 'virement');
        $this->payerFacture($this->factureComptable(), 118000, 'especes');
        $autre = Ligne::where('compte_id', Compte::where('code', '5711')->value('id'))->first();
        $r = $this->rapprochement(118000);

        try {
            $this->service()->pointer($r, [$autre->id], null);
            $this->fail('Ligne d’un autre compte pointée.');
        } catch (ComptaException) {
            $this->addToAssertionCount(1);
        }

        $this->service()->pointer($r, $this->service()->situation($r)['lignes_non_pointees']->pluck('id')->all(), null);
        $this->service()->valider($r, null);
        $this->expectException(ComptaException::class);
        $this->service()->importer($r->fresh(), $this->fichier("Date;Libellé;Débit;Crédit;Référence\r\n"), null);
    }

    public function test_un_compte_hors_tresorerie_est_refuse_et_le_modele_est_telechargeable()
    {
        try {
            $this->service()->creer(Compte::where('code', '4111')->firstOrFail(), today()->toDateString(), 0, null, null);
            $this->fail('Compte de tiers accepté.');
        } catch (ComptaException) {
            $this->addToAssertionCount(1);
        }
        $modele = $this->service()->modeleCsv();
        $this->assertStringStartsWith("\xEF\xBB\xBFDate;Libellé;Débit;Crédit;Référence", $modele);
    }
}
