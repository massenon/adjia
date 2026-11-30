<?php

namespace Tests\Feature\Facturation;

use App\Models\Facturation\Document;
use App\Services\Facturation\DocumentPresenter;
use App\Services\Facturation\PdfRenderer;

class ExportEtPdfTest extends FacturationTestCase
{
    public function test_le_pdf_est_genere_pour_un_devis_une_facture_et_un_avoir()
    {
        $renderer = app(PdfRenderer::class);
        $facture = $this->factureEmise([$this->ligne(['designation' => 'Œuvre « spéciale » & détails <b>', 'description' => "Ligne 1\nLigne 2"])]);
        $avoir = app(\App\Services\Facturation\InvoiceFactory::class)->avoirDepuisFacture($facture, null, 'Erreur de saisie', null);

        foreach ([$facture, $this->devisEnvoye(), $avoir, $this->brouillon()] as $document) {
            $pdf = $renderer->rendre($document);
            $this->assertGreaterThan(1500, strlen($pdf), $document->libelleType());
            $this->assertStringStartsWith('%PDF-', $pdf);
            $this->assertStringContainsString('%%EOF', $pdf);
        }
        $this->assertSame('PRO-' . now()->year . '-0001.pdf', $renderer->nomFichier($facture));
    }

    public function test_le_pdf_est_servi_en_ligne_ou_en_telechargement_aux_admins()
    {
        $facture = $this->factureEmise();
        $this->actingAs($this->adminFacturation());

        $inline = $this->get(route('admin.facturation.documents.pdf', $facture));
        $inline->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('inline', $inline->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF', $inline->getContent());

        $this->get(route('admin.facturation.documents.pdf', [$facture, 'telecharger' => 1]))
            ->assertHeader('Content-Disposition', 'attachment; filename="' . $facture->numero . '.pdf"');
    }

    public function test_les_donnees_du_document_contiennent_montants_formates_et_montant_en_lettres()
    {
        $facture = $this->factureEmise([$this->ligne(['prix_unitaire' => 1000000, 'quantite' => '1', 'tva_taux' => '0'])]);
        $this->parametres(['tva_active' => '1']);

        $donnees = app(DocumentPresenter::class)->donnees($facture);
        $this->assertSame("1\u{202F}000\u{202F}000\u{00A0}FCFA", $donnees['montants']['total_ttc']);
        $this->assertSame('un million de francs CFA', $donnees['enLettres']);
        $this->assertSame('Un million de francs CFA', $donnees['enLettresMaj']);
        $this->assertSame('0 %', $donnees['tva'][0]['taux']);

        $html = view('facturation.pdf', $donnees)->render();
        $this->assertStringContainsString("1\u{202F}000\u{202F}000\u{00A0}FCFA", $html);
        $this->assertStringContainsString('Facture', $html);
        $this->assertStringContainsString($facture->numero, $html);
        $this->assertStringContainsString('Un million de francs CFA', $html);
        $this->assertStringNotContainsString('<img', $html); // pas de logo disponible en test : aucune image de texte
    }

    public function test_le_document_sans_tva_n_affiche_ni_colonne_ni_ligne_de_tva()
    {
        $this->parametres(['tva_active' => '0', 'mention_sans_tva' => 'TVA non applicable, art. test']);
        $facture = $this->factureEmise();

        $html = view('facturation.pdf', app(DocumentPresenter::class)->donnees($facture))->render();
        $this->assertStringContainsString('TVA non applicable, art. test', $html);
        $this->assertStringNotContainsString('TVA 18', $html);
        $this->assertStringNotContainsString('Total TTC', $html);
    }

    public function test_les_champs_de_facturation_normalisee_n_apparaissent_que_s_ils_sont_renseignes()
    {
        $facture = $this->factureEmise();
        $sans = view('facturation.pdf', app(DocumentPresenter::class)->donnees($facture))->render();
        $this->assertStringNotContainsString('Code MECeF', $sans);
        $this->assertStringNotContainsString('NIM', $sans);
        $this->assertStringNotContainsString('Identifiants de facturation normalisée', $sans);

        $facture->forceFill(['mecef_numero' => 'TEST-123', 'mecef_nim' => 'NIM-TEST'])->save(); // champs modifiables après émission
        $avec = view('facturation.pdf', app(DocumentPresenter::class)->donnees($facture->fresh()))->render();
        $this->assertStringContainsString('TEST-123', $avec);
        $this->assertStringContainsString('NIM-TEST', $avec);
    }

    public function test_export_csv_avec_bom_entetes_francais_et_formules_neutralisees()
    {
        $this->factureEmise([$this->ligne()]);
        $this->brouillon(Document::FACTURE, null, ['client_nom' => '=HYPERLINK("http://x.test","clic")', 'client_entreprise' => '+cmd|calc', 'objet' => '@SUM(A1)', 'client_email' => 'ok@exemple.test']);
        $this->actingAs($this->adminFacturation());

        $reponse = $this->get(route('admin.facturation.documents.export', 'factures'));
        $reponse->assertOk();
        $this->assertStringContainsString('text/csv', $reponse->headers->get('Content-Type'));
        $csv = $reponse->streamedContent();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString('Numéro;Type;Statut;Client;Entreprise', $csv);
        $this->assertStringContainsString('Total TTC (FCFA)', $csv);
        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringContainsString("'+cmd|calc", $csv);
        $this->assertStringContainsString("'@SUM(A1)", $csv);
        $this->assertDoesNotMatchRegularExpression('/;=HYPERLINK|;\+cmd|;@SUM/', $csv);
        $this->assertStringContainsString('118000', $csv);
    }

    public function test_l_export_respecte_les_filtres()
    {
        $this->factureEmise();
        $this->actingAs($this->adminFacturation());

        $csv = $this->get(route('admin.facturation.documents.export', ['segment' => 'factures', 'statut' => 'payee']))->streamedContent();
        $this->assertSame(1, substr_count(trim($csv), "\n") + 1); // seulement l'en-tête
    }
}
