<?php

namespace Tests\Feature\Facturation;

use App\Models\Facturation\Document;
use App\Services\Facturation\LienClient;
use App\Services\Facturation\DocumentService;
use Illuminate\Support\Facades\URL;

class LienPublicTest extends FacturationTestCase
{
    private function lien(Document $d): string
    {
        return app(LienClient::class)->url($d);
    }

    public function test_le_lien_signe_affiche_le_document_sans_authentification()
    {
        $facture = $this->factureEmise();

        $this->get($this->lien($facture))
            ->assertOk()
            ->assertSee($facture->numero)
            ->assertSee('Télécharger le PDF')
            ->assertSee('noindex', false)
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->assertNotNull($facture->fresh()->consulte_le);
        $this->assertContains('consultation', $facture->journal()->pluck('action')->all());
    }

    public function test_le_pdf_se_telecharge_par_le_lien_signe()
    {
        $facture = $this->factureEmise();
        $reponse = $this->get(URL::temporarySignedRoute('facturation.public.pdf', now()->addHour(), ['jeton' => $facture->jeton]));

        $reponse->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $reponse->getContent());
    }

    public function test_lien_expire_refuse()
    {
        $facture = $this->factureEmise();
        $expire = URL::temporarySignedRoute('facturation.public.show', now()->subMinute(), ['jeton' => $facture->jeton]);

        $this->get($expire)->assertForbidden();
    }

    public function test_lien_falsifie_ou_non_signe_refuse()
    {
        $facture = $this->factureEmise();
        $autre = $this->factureEmise();

        $this->get(route('facturation.public.show', $facture->jeton))->assertForbidden();                        // pas de signature
        $this->get($this->lien($facture) . 'x')->assertForbidden();                                              // signature altérée
        $falsifie = str_replace($facture->jeton, $autre->jeton, $this->lien($facture));
        $this->get($falsifie)->assertForbidden();                                                                 // jeton d'un autre document
        $prolonge = preg_replace('/expires=\d+/', 'expires=' . now()->addYears(5)->timestamp, $this->lien($facture));
        $this->get($prolonge)->assertForbidden();                                                                 // échéance repoussée
        $this->assertNull($facture->fresh()->consulte_le);
    }

    public function test_un_brouillon_n_est_jamais_expose()
    {
        $brouillon = $this->brouillon();

        $this->get(URL::temporarySignedRoute('facturation.public.show', now()->addDay(), ['jeton' => $brouillon->jeton]))->assertNotFound();
    }

    public function test_acceptation_d_un_devis_par_le_client()
    {
        $devis = $this->devisEnvoye();
        $page = $this->get($this->lien($devis))->assertOk()->assertSee('Accepter le devis')->assertSee('name="_token"', false);
        preg_match('/action="([^"]*accepter[^"]*)"/', $page->getContent(), $m);
        $action = html_entity_decode($m[1]);

        $this->post($action, ['nom' => 'Awa Client', 'accord' => '1'])->assertRedirect();

        $devis = $devis->fresh();
        $this->assertSame('accepte', $devis->statut);
        $this->assertSame('Awa Client', $devis->accepte_nom);
        $this->assertNotNull($devis->accepte_le);
        $entree = $devis->journal()->where('action', 'acceptation')->first();
        $this->assertSame('Client', $entree->acteur);
    }

    public function test_acceptation_exige_nom_et_case_cochee_et_une_signature_valide()
    {
        $devis = $this->devisEnvoye();
        $action = URL::temporarySignedRoute('facturation.public.accepter', now()->addDay(), ['jeton' => $devis->jeton]);

        $this->from($this->lien($devis))->post($action, ['nom' => '', 'accord' => ''])->assertSessionHasErrors(['nom', 'accord']);
        $this->post(route('facturation.public.accepter', $devis->jeton), ['nom' => 'Awa', 'accord' => '1'])->assertForbidden();
        $this->assertSame('envoye', $devis->fresh()->statut);
    }

    public function test_acceptation_impossible_apres_expiration_ou_pour_une_facture()
    {
        $devis = app(DocumentService::class)->emettre($this->brouillon(Document::DEVIS, null, ['validite_jusqu_au' => today()->subDay()->toDateString()]), null);
        $action = URL::temporarySignedRoute('facturation.public.accepter', now()->addDay(), ['jeton' => $devis->jeton]);
        $this->from($this->lien($devis))->post($action, ['nom' => 'Awa', 'accord' => '1'])->assertSessionHas('error');
        $this->assertSame('envoye', $devis->fresh()->statut);

        $facture = $this->factureEmise();
        $action = URL::temporarySignedRoute('facturation.public.accepter', now()->addDay(), ['jeton' => $facture->jeton]);
        $this->from($this->lien($facture))->post($action, ['nom' => 'Awa', 'accord' => '1'])->assertSessionHas('error');
        $this->assertSame('emise', $facture->fresh()->statut);
    }

    public function test_la_page_n_expose_pas_le_formulaire_d_acceptation_pour_une_facture()
    {
        $this->get($this->lien($this->factureEmise()))->assertOk()->assertDontSee('Accepter le devis');
    }
}
