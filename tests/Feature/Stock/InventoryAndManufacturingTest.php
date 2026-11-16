<?php

namespace Tests\Feature\Stock;

use App\Models\Stock\Inventaire;
use App\Models\Stock\Mouvement;
use App\Models\Stock\OrdreFabrication;
use App\Services\Stock\BomService;
use App\Services\Stock\InventoryService;
use App\Services\Stock\ManufacturingService;
use Illuminate\Validation\ValidationException;

class InventoryAndManufacturingTest extends StockTestCase
{
    public function test_l_inventaire_calcule_les_ecarts_et_genere_les_ajustements(): void
    {
        $a = $this->articleEnStock('10');
        $b = $this->articleEnStock('4');
        $c = $this->articleEnStock('2');
        $service = app(InventoryService::class);

        $inventaire = $service->ouvrir($this->atelier()->id, today()->toDateString(), null, null);
        $lignes = $inventaire->lignes->keyBy('article_id');
        $this->assertSame('10.000', (string) $lignes[$a->id]->quantite_theorique);

        $service->saisir($inventaire, [
            $lignes[$a->id]->id => ['comptee' => '8,5', 'motif' => 'Chutes non retrouvées'],
            $lignes[$b->id]->id => ['comptee' => '4'],
            // $c non compté : ignoré
        ]);
        $this->assertSame(1, $service->valider($inventaire, null));   // un seul ajustement (a) : b est conforme

        $this->assertSame('8.500', $this->total($a));
        $this->assertSame('4.000', $this->total($b));
        $this->assertSame('2.000', $this->total($c));
        $mouvement = Mouvement::where('type', 'ajustement_inventaire')->firstOrFail();
        $this->assertSame('-1.500', $mouvement->quantite);
        $this->assertSame('Chutes non retrouvées', $mouvement->motif);
        $this->assertSame($inventaire->reference(), $mouvement->reference_document);
        $this->assertSame('-1.500', (string) $lignes[$a->id]->refresh()->ecart);
        $this->assertSame(Inventaire::VALIDE, $inventaire->refresh()->statut);
    }

    public function test_un_inventaire_valide_n_est_plus_modifiable_et_ne_se_rejoue_pas(): void
    {
        $this->articleEnStock('10');
        $service = app(InventoryService::class);
        $inventaire = $service->ouvrir($this->atelier()->id, today()->toDateString(), null, null);
        $service->saisir($inventaire, [$inventaire->lignes->first()->id => ['comptee' => '9']]);
        $service->valider($inventaire, null);

        $this->expectException(ValidationException::class);
        $service->valider($inventaire->refresh(), null);
    }

    public function test_un_inventaire_sans_comptage_ne_peut_pas_etre_valide(): void
    {
        $this->articleEnStock('10');
        $service = app(InventoryService::class);

        $this->expectException(ValidationException::class);
        $service->valider($service->ouvrir($this->atelier()->id, today()->toDateString(), null, null), null);
    }

    private function trophee(bool $suivi = true): array
    {
        $acrylique = $this->articleEnStock('10', 18000);
        $colle = $this->articleEnStock('1', 4000);
        $fini = $this->article(['type' => 'produit_fini', 'suivre_ventes' => $suivi]);
        app(BomService::class)->enregistrer($fini, ['nom' => 'Trophée'], [
            ['composant_id' => $acrylique->id, 'quantite' => '0.25', 'perte_pct' => '10'],
            ['composant_id' => $colle->id, 'quantite' => '0.05', 'perte_pct' => '0'],
        ]);

        return [$fini, $acrylique, $colle];
    }

    public function test_les_besoins_incluent_la_perte_et_le_cout_de_revient(): void
    {
        [$fini, $acrylique] = $this->trophee();
        $bom = app(BomService::class);

        $besoins = collect($bom->besoins($fini->nomenclature, '4'))->keyBy('composant_id');
        $this->assertSame('1.100', $besoins[$acrylique->id]['quantite']);    // 4 × 0,25 × 1,10
        // Coût unitaire : 0,275 × 18 000 = 4 950 + 0,05 × 4 000 = 200.
        $this->assertSame(5150, $bom->coutUnitaire($fini->nomenclature));
    }

    public function test_l_ordre_de_fabrication_consomme_les_matieres_et_entre_le_produit_fini(): void
    {
        [$fini, $acrylique, $colle] = $this->trophee();
        $service = app(ManufacturingService::class);
        $ordre = $service->creer(['article_id' => $fini->id, 'emplacement_id' => $this->atelier()->id, 'quantite' => '4'], null);
        $this->assertNull($ordre->numero);
        $this->assertSame('10.000', $this->total($acrylique), 'Rien ne sort avant la validation.');

        $ordre = $service->valider($ordre, null);

        $this->assertSame('OF-' . now()->format('Y') . '-0001', $ordre->numero);
        $this->assertSame(OrdreFabrication::VALIDE, $ordre->statut);
        $this->assertSame('8.900', $this->total($acrylique));
        $this->assertSame('0.800', $this->total($colle));
        $this->assertSame('4.000', $this->total($fini));
        $this->assertSame(2, Mouvement::where('type', 'sortie_fabrication')->count());
        // Coût de revient du produit fini = (1,1 × 18 000 + 0,2 × 4 000) / 4 = 5 150.
        $this->assertSame(5150, $fini->refresh()->cmp);
        $this->assertCount(2, $ordre->lignes);
    }

    public function test_un_produit_fini_non_suivi_n_entre_pas_en_stock(): void
    {
        [$fini] = $this->trophee(false);
        $service = app(ManufacturingService::class);

        $service->valider($service->creer(['article_id' => $fini->id, 'emplacement_id' => $this->atelier()->id, 'quantite' => '1'], null), null);

        $this->assertSame('0.000', $this->total($fini));
        $this->assertSame(0, Mouvement::where('type', 'entree_fabrication')->count());
    }

    public function test_matieres_insuffisantes_rien_n_est_consomme(): void
    {
        [$fini, $acrylique, $colle] = $this->trophee();
        $service = app(ManufacturingService::class);
        $ordre = $service->creer(['article_id' => $fini->id, 'emplacement_id' => $this->atelier()->id, 'quantite' => '100'], null);

        try {
            $service->valider($ordre, null);
            $this->fail('La validation doit être refusée.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString($acrylique->nom, $e->errors()['stock'][0]);
        }
        $this->assertSame('10.000', $this->total($acrylique));
        $this->assertSame('1.000', $this->total($colle));
        $this->assertNull($ordre->refresh()->numero);
        $this->assertSame(OrdreFabrication::BROUILLON, $ordre->statut);
    }

    public function test_un_ordre_valide_ne_se_valide_pas_deux_fois(): void
    {
        [$fini] = $this->trophee();
        $service = app(ManufacturingService::class);
        $ordre = $service->valider($service->creer(['article_id' => $fini->id, 'emplacement_id' => $this->atelier()->id, 'quantite' => '1'], null), null);

        $this->expectException(ValidationException::class);
        $service->valider($ordre, null);
    }

    public function test_une_nomenclature_ne_peut_pas_former_de_boucle(): void
    {
        $a = $this->article(['type' => 'produit_fini']);
        $b = $this->article(['type' => 'produit_fini']);
        $bom = app(BomService::class);
        $bom->enregistrer($a, ['nom' => 'A'], [['composant_id' => $b->id, 'quantite' => '1']]);

        $this->expectException(ValidationException::class);
        $bom->enregistrer($b, ['nom' => 'B'], [['composant_id' => $a->id, 'quantite' => '1']]);
    }
}
