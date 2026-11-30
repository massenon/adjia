<?php

namespace Tests\Feature\Facturation;

use App\Mail\DocumentMail;
use App\Models\Facturation\Document;
use App\Services\Facturation\DocumentPresenter;
use App\Services\Facturation\DocumentService;
use App\Services\Facturation\InvoiceFactory;
use App\Services\Facturation\LienClient;
use App\Services\Facturation\PaymentService;
use App\Support\Facturation\ProForma;

/** Les documents émis sont des factures pro forma : libellés, mention, « Acquittée », numérotation PRO, champs normalisés masqués. */
class ProFormaTest extends FacturationTestCase
{
    private function pdfHtml(Document $d): string
    {
        return view('facturation.pdf', app(DocumentPresenter::class)->donnees($d))->render();
    }

    private function payer(Document $facture): Document
    {
        app(PaymentService::class)->enregistrer($facture, ['montant' => $facture->total_ttc, 'date_paiement' => today()->toDateString(), 'mode' => 'especes'], null);

        return $facture->fresh();
    }

    public function test_les_libelles_visibles_sont_pro_forma_et_le_type_technique_reste_facture()
    {
        $facture = $this->factureEmise();

        $this->assertSame('facture', $facture->type);
        $this->assertSame('Facture pro forma', $facture->libelleType());
        $this->assertSame('Avoir sur facture pro forma', Document::TYPES[Document::AVOIR]);
        $this->assertStringContainsString('(facture pro forma)', $this->brouillon()->reference());
        $this->assertSame('Acquittée', $this->payer($facture)->libelleStatut());
    }

    public function test_numerotation_par_defaut_pro_et_prefixe_configurable()
    {
        $this->assertStringStartsWith('PRO-' . now()->year . '-0001', $this->factureEmise()->numero);

        $this->parametres(['prefixe_facture' => 'PF']);
        $this->assertStringStartsWith('PF-', $this->factureEmise()->numero);
    }

    public function test_le_pdf_porte_la_mention_et_le_titre_pro_forma()
    {
        $html = $this->pdfHtml($this->factureEmise());

        $this->assertStringContainsString('Facture pro forma', $html);
        $this->assertStringContainsString(e(ProForma::MENTION), $html);
        $this->assertStringNotContainsString('Acquittée', $html);
        $this->assertStringNotContainsString('Code MECeF', $html);
    }

    public function test_un_devis_ne_porte_pas_la_mention()
    {
        $this->assertStringNotContainsString(e(ProForma::MENTION), $this->pdfHtml($this->devisEnvoye()));
    }

    public function test_un_document_paye_affiche_acquittee_sans_valeur_fiscale()
    {
        $payee = $this->payer($this->factureEmise());

        $this->assertStringContainsString('Acquittée', $this->pdfHtml($payee));
        $this->get(app(LienClient::class)->url($payee))->assertOk()->assertSee('Acquittée')->assertSee('sans valeur fiscale');
    }

    public function test_la_page_client_affiche_la_mention_et_le_pdf_reel_se_genere()
    {
        $facture = $this->factureEmise();

        $this->get(app(LienClient::class)->url($facture))->assertOk()->assertSee('Facture pro forma')->assertSee(e(ProForma::MENTION), false);
        $this->assertStringStartsWith('%PDF', app(\App\Services\Facturation\PdfRenderer::class)->rendre($facture));
    }

    public function test_la_mention_est_parametrable_et_figee_a_l_emission()
    {
        $this->parametres(['mention_pro_forma' => 'Mention maison : pas une facture normalisée.']);
        $facture = $this->factureEmise();
        $this->parametres(['mention_pro_forma' => 'Autre texte plus tard.']);

        $html = $this->pdfHtml($facture->fresh());

        $this->assertStringContainsString('Mention maison', $html);
        $this->assertStringNotContainsString('Autre texte plus tard', $html);
    }

    public function test_les_champs_normalises_n_apparaissent_que_remplis()
    {
        $facture = $this->factureEmise();
        $facture->forceFill(['mecef_code' => 'CODE-TEST-1'])->save();

        $html = $this->pdfHtml($facture->fresh());

        $this->assertStringContainsString('CODE-TEST-1', $html);
        $this->assertStringContainsString('Identifiants de facturation normalisée', $html);
    }

    public function test_l_avoir_est_un_avoir_sur_facture_pro_forma()
    {
        $facture = $this->factureEmise();
        $avoir = app(DocumentService::class)->emettre(app(InvoiceFactory::class)->avoirDepuisFacture($facture, null, 'Erreur de commande', null), null);

        $this->assertSame('Avoir sur facture pro forma', $avoir->libelleType());
        $html = $this->pdfHtml($avoir);
        $this->assertStringContainsString(e(ProForma::MENTION), $html);
        $this->assertStringContainsString('Facture pro forma d’origine', $html);
        $this->assertSame('Annulée', $facture->fresh()->libelleStatut());
    }

    public function test_l_email_d_envoi_porte_la_mention_et_le_libelle()
    {
        $facture = $this->factureEmise();

        $mail = new DocumentMail($facture, app(LienClient::class)->url($facture));
        $html = $mail->render();

        $this->assertStringContainsString('facture pro forma', $html);
        $this->assertStringContainsString(e(ProForma::MENTION), $html);
        $this->assertStringContainsString('Facture pro forma', $mail->build()->subject);
    }

    public function test_l_ecran_admin_affiche_l_encart_d_avertissement_et_les_libelles()
    {
        $facture = $this->factureEmise();
        $this->actingAs($this->adminFacturation());

        $this->get(route('admin.facturation.documents.index', 'factures'))
            ->assertOk()->assertSee('Factures pro forma')->assertSee('Nouvelle facture pro forma')
            ->assertSee('ni des pièces comptables ou fiscales', false)->assertSee('ne remplacent pas la facture normalisée', false);
        $this->get(route('admin.facturation.documents.show', $facture))->assertOk()->assertSee('Facture pro forma ' . $facture->numero)
            ->assertSee('Créer un avoir sur facture pro forma');
        $this->get(route('admin.facturation.documents.index', 'avoirs'))->assertOk()->assertSee('Avoirs sur factures pro forma');
        $this->get(route('admin.facturation.documents.export', 'factures'))->assertOk();
    }
}
