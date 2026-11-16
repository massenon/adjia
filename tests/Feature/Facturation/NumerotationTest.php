<?php

namespace Tests\Feature\Facturation;

use App\Models\Facturation\Document;
use App\Services\Facturation\DocumentService;
use App\Services\Facturation\NumberingService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use LogicException;
use RuntimeException;

class NumerotationTest extends FacturationTestCase
{
    public function test_numeros_sequentiels_par_type_sans_trou()
    {
        Carbon::setTestNow('2026-03-10 09:00:00');
        $service = app(DocumentService::class);

        $numeros = [];
        foreach ([Document::FACTURE, Document::FACTURE, Document::DEVIS, Document::FACTURE, Document::DEVIS] as $type) {
            $numeros[] = $service->emettre($this->brouillon($type), null)->numero;
        }

        $this->assertSame(['FAC-2026-0001', 'FAC-2026-0002', 'DEV-2026-0001', 'FAC-2026-0003', 'DEV-2026-0002'], $numeros);
    }

    public function test_un_brouillon_n_a_pas_de_numero_et_sa_suppression_ne_laisse_pas_de_trou()
    {
        $brouillon = $this->brouillon();
        $this->assertNull($brouillon->numero);
        app(DocumentService::class)->supprimerBrouillon($brouillon);

        $this->assertSame('FAC-' . now()->year . '-0001', app(DocumentService::class)->emettre($this->brouillon(), null)->numero);
    }

    public function test_la_numerotation_repart_de_un_chaque_annee()
    {
        Carbon::setTestNow('2026-12-31 23:00:00');
        $this->assertSame('FAC-2026-0001', app(DocumentService::class)->emettre($this->brouillon(), null)->numero);
        Carbon::setTestNow('2027-01-01 08:00:00');
        $this->assertSame('FAC-2027-0001', app(DocumentService::class)->emettre($this->brouillon(), null)->numero);
        $this->assertSame('AV-2027-0001', DB::transaction(fn () => app(NumberingService::class)->prochain('avoir', 2027)['numero']));
    }

    public function test_une_emission_qui_echoue_ne_consomme_aucun_numero()
    {
        $service = app(DocumentService::class);
        $premier = $service->emettre($this->brouillon(), null);

        // Émission interrompue après l'attribution du numéro : tout est annulé, compteur compris.
        try {
            DB::transaction(function () {
                app(NumberingService::class)->prochain(Document::FACTURE);
                throw new RuntimeException('panne simulée');
            });
        } catch (RuntimeException) {
        }
        $vide = $this->brouillon(Document::FACTURE);
        DB::table('fact_lignes')->where('document_id', $vide->id)->delete();
        try {
            $service->emettre($vide, null); // refusé : aucune ligne
        } catch (\Throwable) {
        }

        $suivant = $service->emettre($this->brouillon(), null);
        $this->assertSame(1, $premier->sequence);
        $this->assertSame(2, $suivant->sequence);
        $this->assertSame([1, 2], Document::where('type', 'facture')->whereNotNull('numero')->orderBy('sequence')->pluck('sequence')->all());
    }

    public function test_emissions_entrelacees_donnent_des_numeros_uniques_et_continus()
    {
        // Simule des requêtes concurrentes : brouillons créés d'abord, émis dans le désordre, avec des échecs au milieu.
        $service = app(DocumentService::class);
        $brouillons = collect(range(1, 8))->map(fn () => $this->brouillon());
        $ordre = [5, 2, 7, 0, 3, 6, 1, 4];
        foreach ($ordre as $i => $indice) {
            if ($i % 3 === 0) {
                try {
                    DB::transaction(function () {
                        app(NumberingService::class)->prochain(Document::FACTURE);
                        throw new RuntimeException('échec');
                    });
                } catch (RuntimeException) {
                }
            }
            $service->emettre($brouillons[$indice], null);
        }

        $sequences = Document::where('type', 'facture')->orderBy('sequence')->pluck('sequence')->all();
        $this->assertSame(range(1, 8), $sequences);
        $this->assertSame(8, Document::whereNotNull('numero')->distinct()->count('numero'));
    }

    public function test_la_base_interdit_deux_documents_avec_le_meme_numero()
    {
        $emise = $this->factureEmise();
        $autre = $this->brouillon();

        $this->expectException(QueryException::class);
        DB::table('fact_documents')->where('id', $autre->id)->update(['numero' => $emise->numero]);
    }

    public function test_la_numerotation_exige_une_transaction()
    {
        // RefreshDatabase ouvre une transaction englobante : on la simule en la fermant.
        DB::rollBack();
        try {
            $this->expectException(LogicException::class);
            app(NumberingService::class)->prochain(Document::FACTURE);
        } finally {
            DB::beginTransaction();
        }
    }

    public function test_les_prefixes_sont_pris_dans_les_parametres()
    {
        $this->parametres(['prefixe_facture' => 'FA', 'prefixe_devis' => 'DV', 'prefixe_avoir' => 'AVR']);
        Carbon::setTestNow('2026-05-01');

        $this->assertSame('FA-2026-0001', app(DocumentService::class)->emettre($this->brouillon(), null)->numero);
        $this->assertSame('DV-2026-0001', app(DocumentService::class)->emettre($this->brouillon(Document::DEVIS), null)->numero);
    }
}
