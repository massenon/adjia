<?php

namespace Tests\Feature\Facturation;

use App\Models\Facturation\Document;
use App\Services\Facturation\DocumentService;
use App\Services\Facturation\FacturationStats;
use App\Services\Facturation\InvoiceFactory;
use App\Services\Facturation\PaymentService;
use Illuminate\Support\Facades\Artisan;

class StatistiquesTest extends FacturationTestCase
{
    private function stats(): array
    {
        return app(FacturationStats::class)->tableauDeBord(now()->subDays(29)->startOfDay(), now()->endOfDay());
    }

    public function test_base_vide_aucun_chiffre_invente()
    {
        $s = $this->stats();

        $this->assertSame(0, $s['facture_ttc']);
        $this->assertSame(0, $s['encaisse']);
        $this->assertSame(0, $s['impayes_montant']);
        $this->assertNull($s['taux_acceptation']);
        $this->assertSame([], $s['graphiques']['modes']);
        $this->assertSame([], $s['graphiques']['statuts']);
        $this->assertCount(12, $s['graphiques']['mois']);
    }

    public function test_indicateurs_calcules_depuis_les_documents()
    {
        $documents = app(DocumentService::class);
        $a = $this->factureEmise();                                                  // 118 000 TTC / 100 000 HT
        $b = $this->factureEmise([$this->ligne(['prix_unitaire' => 200000])]);       // 236 000 TTC
        $retard = $documents->emettre($this->brouillon(Document::FACTURE, null, ['date_echeance' => today()->subDays(5)->toDateString()]), null); // 118 000
        $this->brouillon(); // un brouillon n'est compté nulle part

        $paiements = app(PaymentService::class);
        $paiements->enregistrer($a, ['montant' => 118000, 'date_paiement' => today()->toDateString(), 'mode' => 'mobile_money'], null);
        $paiements->enregistrer($b, ['montant' => 36000, 'date_paiement' => today()->toDateString(), 'mode' => 'especes'], null);
        $documents->emettre(app(InvoiceFactory::class)->avoirDepuisFacture($retard->fresh(), null, 'Annulation', null), null); // avoir de 118 000 : annule $retard

        $s = $this->stats();
        $this->assertSame(118000 + 236000 + 118000 - 118000, $s['facture_ttc']);       // net d'avoir
        $this->assertSame(100000 + 200000, $s['facture_ht']);
        $this->assertSame(154000, $s['encaisse']);
        $this->assertSame(200000, $s['impayes_montant']);                            // $b : 236 000 - 36 000 ($retard annulée)
        $this->assertSame(1, $s['impayes_nombre']);
        $this->assertSame(0, $s['retard_nombre']);                                   // la facture en retard est annulée par avoir
        $this->assertSame(['Mobile Money' => 118000, 'Espèces' => 36000], $s['graphiques']['modes']);
        $this->assertSame(354000, array_sum(array_column($s['graphiques']['mois'], 'facture')));
    }

    public function test_facture_en_retard_et_devis_en_cours()
    {
        $documents = app(DocumentService::class);
        $documents->emettre($this->brouillon(Document::FACTURE, null, ['date_echeance' => today()->subDays(3)->toDateString()]), null);
        $this->devisEnvoye();
        $this->devisEnvoye();

        $s = $this->stats();
        $this->assertSame(1, $s['retard_nombre']);
        $this->assertSame(118000, $s['retard_montant']);
        $this->assertSame(2, $s['devis_en_cours_nombre']);
        $this->assertSame(236000, $s['devis_en_cours_montant']);
    }

    public function test_taux_d_acceptation_sur_les_devis_tranches()
    {
        $documents = app(DocumentService::class);
        $accepte = $this->devisEnvoye();
        $refuse = $this->devisEnvoye();
        $this->devisEnvoye(); // sans réponse : non compté
        $documents->changerStatutDevis($accepte, 'accepte', null);
        $documents->changerStatutDevis($refuse, 'refuse', null);

        $s = $this->stats();
        $this->assertSame(1, $s['devis_acceptes']);
        $this->assertSame(2, $s['devis_decides']);
        $this->assertSame(50.0, $s['taux_acceptation']);
    }

    public function test_la_commande_d_expiration_est_planifiee_et_fonctionne()
    {
        $documents = app(DocumentService::class);
        $documents->emettre($this->brouillon(Document::DEVIS, null, ['validite_jusqu_au' => today()->subDay()->toDateString()]), null);
        $valide = $this->devisEnvoye();

        Artisan::call('facturation:expirer-devis');

        $this->assertStringContainsString('1 devis expiré', Artisan::output());
        $this->assertSame('envoye', $valide->fresh()->statut);
        $this->assertSame(1, Document::where('statut', 'expire')->count());
        $this->assertTrue(collect(app(\Illuminate\Console\Scheduling\Schedule::class)->events())->contains(fn ($e) => str_contains($e->command, 'facturation:expirer-devis')));
    }
}
