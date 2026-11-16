<?php

namespace Tests\Feature\Compta;

use App\Exceptions\Compta\ComptaException;
use App\Models\Compta\Compte;
use App\Models\Compta\Depense;
use App\Models\Compta\Ecriture;
use App\Services\Compta\DepenseService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class DepenseTest extends ComptaTestCase
{
    private function donnees(array $surcharge = []): array
    {
        return $surcharge + ['date_depense' => today()->toDateString(), 'libelle' => 'Loyer de l’atelier', 'compte_id' => Compte::where('code', '6226')->value('id'), 'montant_ttc' => 118000, 'tva_taux' => '18', 'mode' => 'especes'];
    }

    private function lignes(Ecriture $e): array
    {
        return $e->lignes()->with('compte')->get()->mapWithKeys(fn ($l) => [$l->compte->code => [$l->debit, $l->credit]])->all();
    }

    public function test_depense_avec_tva_deductible_genere_l_ecriture_equilibree()
    {
        $r = app(DepenseService::class)->enregistrer($this->donnees(), null, null);

        $this->assertSame(Ecriture::VALIDEE, $r['ecriture']->statut);
        $this->assertSame('CA', $r['ecriture']->journal->code);
        $this->assertSame(['6226' => [100000, 0], '4452' => [18000, 0], '5711' => [0, 118000]], $this->lignes($r['ecriture']));
        $this->assertSame(['montant_ht' => 100000, 'montant_tva' => 18000], $r['depense']->only(['montant_ht', 'montant_tva']));
    }

    public function test_depense_sans_tva_n_a_pas_de_ligne_de_tva()
    {
        $r = app(DepenseService::class)->enregistrer($this->donnees(['tva_taux' => '0', 'montant_ttc' => 45000, 'mode' => 'mobile_money']), null, null);

        $this->assertSame(['6226' => [45000, 0], '551' => [0, 45000]], $this->lignes($r['ecriture']));
        $this->assertSame('MM', $r['ecriture']->journal->code);
    }

    public function test_decomposition_ttc_arrondi_au_franc_et_tva_par_difference()
    {
        $this->assertSame([8475, 1525], app(DepenseService::class)->decomposer(10000, '18'));
        $this->assertSame([10000, 0], app(DepenseService::class)->decomposer(10000, '0'));
        $this->assertSame([9091, 909], app(DepenseService::class)->decomposer(10000, '10'));
    }

    public function test_depense_a_payer_plus_tard_exige_un_fournisseur_puis_credite_401()
    {
        try {
            app(DepenseService::class)->enregistrer($this->donnees(['mode' => 'credit']), null, null);
            $this->fail('Dette sans fournisseur acceptée.');
        } catch (ComptaException $e) {
            $this->assertStringContainsString('fournisseur', $e->getMessage());
        }
        $this->assertSame(0, Depense::count());

        $fournisseur = $this->fournisseur('Bailleur');
        $r = app(DepenseService::class)->enregistrer($this->donnees(['mode' => 'credit', 'fournisseur_id' => $fournisseur->id]), null, null);

        $this->assertSame('AC', $r['ecriture']->journal->code);
        $this->assertSame([0, 118000], $this->lignes($r['ecriture'])['4011']);
        $this->assertSame('fournisseur:' . $fournisseur->id, $r['ecriture']->lignes()->where('credit', '>', 0)->value('tiers_cle'));
    }

    public function test_reglement_fournisseur_debite_401_et_credite_la_banque()
    {
        $fournisseur = $this->fournisseur('Bailleur');
        app(DepenseService::class)->enregistrer($this->donnees(['mode' => 'credit', 'fournisseur_id' => $fournisseur->id]), null, null);

        $e = app(DepenseService::class)->reglerFournisseur($fournisseur->id, 118000, today()->toDateString(), 'virement', 'VIR-8', null);

        $this->assertSame('BQ', $e->journal->code);
        $this->assertSame(['4011' => [118000, 0], '521' => [0, 118000]], $this->lignes($e));
        $this->assertSame(0, $this->solde('4011'));
    }

    public function test_compte_de_charge_obligatoire_et_montant_positif()
    {
        foreach ([['compte_id' => Compte::where('code', '706')->value('id')], ['montant_ttc' => 0]] as $surcharge) {
            try {
                app(DepenseService::class)->enregistrer($this->donnees($surcharge), null, null);
                $this->fail('Dépense invalide acceptée.');
            } catch (ComptaException) {
                $this->addToAssertionCount(1);
            }
        }
        $this->assertSame(0, Ecriture::count());
    }

    public function test_justificatif_stocke_en_prive_et_servi_seulement_aux_utilisateurs_autorises()
    {
        Storage::fake('local');
        $this->actingAs($this->adminCompta());

        $this->post(route('admin.compta.depenses.store'), [
            'date_depense' => today()->toDateString(), 'libelle' => 'Électricité', 'compte' => '6052 - Fournitures non stockables- Electricité', 'montant_ttc' => 20000, 'tva_taux' => '0', 'mode' => 'especes',
            'justificatif' => UploadedFile::fake()->create('facture.pdf', 100, 'application/pdf'),
        ])->assertRedirect(route('admin.compta.depenses.index'))->assertSessionHas('success');

        $depense = Depense::firstOrFail();
        $this->assertSame('6052', $depense->compte->code);
        Storage::disk('local')->assertExists($depense->justificatif);
        $this->assertStringStartsNotWith('public', $depense->justificatif);
        $this->get(route('admin.compta.depenses.justificatif', $depense))->assertOk()->assertHeader('content-disposition');

        $this->actingAs($this->creerUtilisateur(0));
        $this->get(route('admin.compta.depenses.justificatif', $depense))->assertRedirect(route('front'));
    }

    public function test_justificatif_de_type_dangereux_refuse()
    {
        Storage::fake('local');
        $this->actingAs($this->adminCompta());

        $this->post(route('admin.compta.depenses.store'), [
            'date_depense' => today()->toDateString(), 'libelle' => 'X', 'compte' => '6226', 'montant_ttc' => 1000, 'mode' => 'especes',
            'justificatif' => UploadedFile::fake()->create('script.php', 1, 'application/x-php'),
        ])->assertSessionHasErrors('justificatif');
        $this->assertSame(0, Depense::count());
    }

    public function test_depense_dont_le_compte_de_tresorerie_manque_reste_en_brouillon()
    {
        app(\App\Services\Compta\AccountMapping::class)->enregistrer(['paiement.especes' => '']);

        $r = app(DepenseService::class)->enregistrer($this->donnees(), null, null);

        $this->assertSame(Ecriture::BROUILLON, $r['ecriture']->statut);
        $this->assertStringContainsString('Aucun compte', $r['ecriture']->message);
        $this->assertSame(1, Depense::count());
    }
}
