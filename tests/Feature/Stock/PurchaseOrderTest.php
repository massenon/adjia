<?php

namespace Tests\Feature\Stock;

use App\Models\Stock\BonCommande;
use App\Models\Stock\Mouvement;
use App\Services\Stock\PurchaseOrderPdf;
use App\Services\Stock\PurchaseOrderService;
use Illuminate\Validation\ValidationException;

class PurchaseOrderTest extends StockTestCase
{
    private function service(): PurchaseOrderService
    {
        return app(PurchaseOrderService::class);
    }

    private function bon(array $lignes = null, array $entete = []): BonCommande
    {
        $fournisseur = $this->fournisseur();
        $article = $this->article();

        return $this->service()->enregistrer(null, $entete + ['fournisseur_id' => $fournisseur->id, 'emplacement_id' => $this->atelier()->id], $lignes ?? [
            ['article_id' => $article->id, 'quantite' => '10', 'prix_unitaire' => 15000],
        ], null);
    }

    public function test_le_brouillon_n_a_pas_de_numero_et_le_total_est_en_fcfa_entiers(): void
    {
        $bon = $this->bon([['article_id' => $this->article()->id, 'quantite' => '2.5', 'prix_unitaire' => 15001]]);

        $this->assertNull($bon->numero);
        $this->assertSame(BonCommande::BROUILLON, $bon->statut);
        $this->assertSame(37503, $bon->total);
    }

    public function test_numerotation_sequentielle_sans_trou(): void
    {
        $a = $this->service()->emettre($this->bon());
        $b = $this->service()->emettre($this->bon());
        $annee = now()->format('Y');

        $this->assertSame("BC-$annee-0001", $a->numero);
        $this->assertSame("BC-$annee-0002", $b->numero);
        $this->assertSame(BonCommande::ENVOYE, $a->statut);
    }

    public function test_un_numero_n_est_pas_consomme_si_l_emission_echoue(): void
    {
        $vide = BonCommande::create(['fournisseur_id' => $this->fournisseur()->id]);
        try {
            $this->service()->emettre($vide);
            $this->fail('Un bon sans ligne ne peut pas être émis.');
        } catch (ValidationException) {
        }

        $this->assertSame('BC-' . now()->format('Y') . '-0001', $this->service()->emettre($this->bon())->numero);
    }

    public function test_un_bon_emis_n_est_plus_modifiable(): void
    {
        $bon = $this->service()->emettre($this->bon());

        $this->expectException(ValidationException::class);
        $this->service()->enregistrer($bon, ['fournisseur_id' => $bon->fournisseur_id], [['article_id' => $this->article()->id, 'quantite' => '1', 'prix_unitaire' => 10]], null);
    }

    public function test_reception_partielle_puis_totale(): void
    {
        $article = $this->article(['unite_achat_id' => $this->unite('rouleau')->id, 'coefficient_achat' => 5]);
        $bon = $this->service()->emettre($this->bon([['article_id' => $article->id, 'quantite' => '4', 'prix_unitaire' => 7500]]));
        $ligne = $bon->lignes()->first();

        // Réception partielle : 1 rouleau de 5 mètres à 7 500 FCFA, soit 1 500 FCFA le mètre.
        $this->service()->recevoir($bon, [$ligne->id => '1'], $this->atelier()->id, null);
        $bon->refresh();
        $this->assertSame(BonCommande::PARTIEL, $bon->statut);
        $this->assertSame('5.000', $this->total($article));
        $this->assertSame(1500, $article->refresh()->cmp);
        $this->assertSame(1500, $article->dernier_prix_achat);
        $this->assertSame('1.000', (string) $ligne->refresh()->quantite_recue);

        // Deuxième réception à un autre prix négocié ? Non : le prix de la ligne s'applique, le CMP reste 1 500.
        $mouvements = $this->service()->recevoir($bon, [$ligne->id => '3'], $this->atelier()->id, null);
        $this->assertCount(1, $mouvements);
        $this->assertSame(BonCommande::RECU, $bon->refresh()->statut);
        $this->assertSame('20.000', $this->total($article));
        $this->assertSame($bon->numero, Mouvement::where('article_id', $article->id)->first()->reference_document);
    }

    public function test_on_ne_peut_pas_recevoir_plus_que_commande(): void
    {
        $bon = $this->service()->emettre($this->bon());
        $ligne = $bon->lignes()->first();

        try {
            $this->service()->recevoir($bon, [$ligne->id => '11'], $this->atelier()->id, null);
            $this->fail('La sur-réception doit être refusée.');
        } catch (ValidationException) {
        }
        $this->assertSame(BonCommande::ENVOYE, $bon->refresh()->statut);
        $this->assertSame('0.000', $this->total($ligne->article));
    }

    public function test_le_meme_formulaire_de_reception_n_est_applique_qu_une_fois(): void
    {
        $bon = $this->service()->emettre($this->bon());
        $ligne = $bon->lignes()->first();

        $this->service()->recevoir($bon, [$ligne->id => '4'], $this->atelier()->id, null, 'jeton-1');
        $this->assertSame([], $this->service()->recevoir($bon->refresh(), [$ligne->id => '4'], $this->atelier()->id, null, 'jeton-1'));

        $this->assertSame('4.000', $this->total($ligne->article));
    }

    public function test_la_reception_met_a_jour_le_cmp_pondere(): void
    {
        $article = $this->articleEnStock('10', 10000, ['unite_achat_id' => null]);
        $bon = $this->service()->emettre($this->bon([['article_id' => $article->id, 'quantite' => '10', 'prix_unitaire' => 20000]]));
        $this->service()->recevoir($bon, [$bon->lignes()->first()->id => '10'], $this->atelier()->id, null);

        $this->assertSame(15000, $article->refresh()->cmp);
    }

    public function test_annulation_uniquement_avant_toute_reception(): void
    {
        $bon = $this->service()->emettre($this->bon());
        $ligne = $bon->lignes()->first();
        $this->service()->recevoir($bon, [$ligne->id => '1'], $this->atelier()->id, null);

        $this->expectException(ValidationException::class);
        $this->service()->annuler($bon->refresh());
    }

    public function test_pdf_du_bon_de_commande_et_lien_whatsapp(): void
    {
        $bon = $this->service()->emettre($this->bon());
        $pdf = app(PurchaseOrderPdf::class)->rendre($bon->fresh(['fournisseur', 'lignes']));

        $this->assertStringStartsWith('%PDF', $pdf);
        $lien = $this->service()->lienWhatsapp($bon->fresh(['fournisseur', 'lignes']));
        $this->assertStringStartsWith('https://wa.me/22901000000', $lien);
        $this->assertStringContainsString(rawurlencode($bon->numero), $lien);
    }
}
