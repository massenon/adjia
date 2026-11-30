<?php

namespace Tests\Feature\Facturation;

use App\Mail\DocumentMail;
use App\Models\Crm\Client;
use App\Models\Crm\Relance;
use App\Models\Facturation\Document;
use App\Services\Facturation\PaymentService;
use Illuminate\Support\Facades\Mail;

/** Parcours HTTP complets de l'administration : éditeur, validation, filtres, paiement, envoi, relance. */
class ParcoursAdminTest extends FacturationTestCase
{
    private function donnees(array $surcharge = []): array
    {
        return $surcharge + [
            'client_nom' => 'Société Test',
            'client_email' => 'achat@exemple.test',
            'client_telephone' => '+22901000000',
            'objet' => 'Enseigne',
            'lignes' => [
                ['designation' => 'Enseigne', 'description' => '', 'quantite' => '2', 'unite' => 'unité', 'prix_unitaire' => '50000', 'remise' => '10', 'tva_taux' => '18', 'produit_id' => ''],
                ['designation' => 'Pose', 'quantite' => '1,5', 'unite' => 'jour', 'prix_unitaire' => '20000', 'remise' => '0', 'tva_taux' => '0'],
            ],
        ];
    }

    public function test_creation_d_un_devis_les_totaux_du_navigateur_sont_ignores()
    {
        $this->actingAs($this->adminFacturation());

        $reponse = $this->post(route('admin.facturation.documents.store', 'devis'), $this->donnees(['total_ttc' => 1, 'total_ht' => 1, 'numero' => 'DEV-HACK', 'statut' => 'accepte']));

        $devis = Document::firstOrFail();
        $reponse->assertRedirect(route('admin.facturation.documents.show', $devis));
        $this->assertSame('brouillon', $devis->statut);
        $this->assertNull($devis->numero);
        $this->assertSame(120000, $devis->total_ht);       // 90 000 + 30 000
        $this->assertSame(16200, $devis->total_tva);        // 18 % de 90 000
        $this->assertSame(136200, $devis->total_ttc);
        $this->assertSame(2, $devis->lignes()->count());
        $this->assertSame('1.500', $devis->lignes()->orderBy('position')->get()[1]->quantite);
    }

    public function test_validation_francaise_des_lignes()
    {
        $this->actingAs($this->adminFacturation());

        $this->post(route('admin.facturation.documents.store', 'factures'), $this->donnees(['lignes' => [
            ['designation' => '', 'quantite' => '0', 'prix_unitaire' => '12,5', 'remise' => '150', 'tva_taux' => '18'],
        ]]))->assertSessionHasErrors(['lignes.0.designation', 'lignes.0.quantite', 'lignes.0.prix_unitaire', 'lignes.0.remise']);
        $this->post(route('admin.facturation.documents.store', 'factures'), $this->donnees(['lignes' => [], 'client_nom' => '']))
            ->assertSessionHasErrors(['lignes', 'client_nom']);
        $this->assertSame(0, Document::count());
    }

    public function test_modification_d_un_brouillon_puis_emission_et_gel()
    {
        $this->actingAs($this->adminFacturation());
        $this->post(route('admin.facturation.documents.store', 'factures'), $this->donnees());
        $facture = Document::firstOrFail();

        $this->get(route('admin.facturation.documents.edit', $facture))->assertOk()->assertSee('Enseigne')->assertSee('fact-form', false);
        $this->put(route('admin.facturation.documents.update', $facture), $this->donnees(['client_nom' => 'Nouveau nom']))->assertSessionHasNoErrors();
        $this->assertSame('Nouveau nom', $facture->fresh()->client_nom);

        $this->post(route('admin.facturation.documents.emettre', $facture))->assertRedirect(route('admin.facturation.documents.show', $facture));
        $this->assertSame('emise', $facture->fresh()->statut);
        $this->assertStringStartsWith('PRO-', $facture->fresh()->numero);

        $this->putJson(route('admin.facturation.documents.update', $facture), $this->donnees(['client_nom' => 'Pirate']))->assertForbidden();
        $this->deleteJson(route('admin.facturation.documents.destroy', $facture))->assertForbidden();
        $this->assertSame('Nouveau nom', $facture->fresh()->client_nom);
    }

    public function test_les_ecrans_principaux_s_affichent()
    {
        $facture = $this->factureEmise();
        $this->devisEnvoye();
        $this->actingAs($this->adminFacturation());

        $this->get(route('admin.facturation.dashboard'))->assertOk()->assertSee('Pro forma émises')->assertSee('chart.js@4.4.1', false);
        $this->get(route('admin.facturation.documents.index', 'factures'))->assertOk()->assertSee($facture->numero)->assertSee('Exporter en CSV');
        $this->get(route('admin.facturation.documents.index', 'devis'))->assertOk();
        $this->get(route('admin.facturation.documents.index', 'avoirs'))->assertOk()->assertSee('Aucun document');
        $this->get(route('admin.facturation.documents.create', 'devis'))->assertOk()->assertSee('Pré-remplir');
        $this->get(route('admin.facturation.documents.create', 'factures'))->assertSee('Commande de la boutique');
        $this->get(route('admin.facturation.documents.show', $facture))->assertOk()->assertSee('Enregistrer un paiement')->assertSee('modal-xl', false)->assertSee('Lien client');
        $this->get(route('admin.facturation.parametres.edit'))->assertOk()->assertSee('Factures pro forma')->assertSee('ni des factures normalisées', false)->assertSee('mention_pro_forma', false);
        $this->get(route('admin.facturation.documents.index', 'avoirs'))->assertSee('<html lang="fr">', false);
    }

    public function test_filtres_recherche_onglets_et_pagination()
    {
        $this->actingAs($this->adminFacturation());
        $a = $this->factureEmise();
        $b = app(\App\Services\Facturation\DocumentService::class)->emettre($this->brouillon(Document::FACTURE, null, ['client_nom' => 'Zoé Boutique']), null);
        app(PaymentService::class)->enregistrer($b, ['montant' => 118000, 'date_paiement' => today()->toDateString(), 'mode' => 'especes'], null);
        $retard = app(\App\Services\Facturation\DocumentService::class)->emettre($this->brouillon(Document::FACTURE, null, ['client_nom' => 'Retardataire', 'date_echeance' => today()->subDays(10)->toDateString()]), null);

        $liste = $this->capturerVue('admin.pages.facturation.index');
        $this->get(route('admin.facturation.documents.index', ['segment' => 'factures', 'q' => 'Zoé']))->assertOk();
        $this->assertSame([$b->id], $liste['documents']->pluck('id')->all());

        $this->get(route('admin.facturation.documents.index', ['segment' => 'factures', 'statut' => 'payee']));
        $this->assertSame([$b->id], $liste['documents']->pluck('id')->all());

        $this->get(route('admin.facturation.documents.index', ['segment' => 'factures', 'statut' => 'en_retard']));
        $this->assertSame([$retard->id], $liste['documents']->pluck('id')->all());
        $this->assertSame(1, $liste['enRetard']);
        $this->assertSame(118000, $liste['totaux']['reste']);

        $this->get(route('admin.facturation.documents.index', ['segment' => 'factures', 'q' => ['injection']]))->assertOk(); // tableau ignoré
        $this->assertSame(3, $liste['total']);
        $this->assertSame(1, $liste['compteurs']['payee']);
        $this->assertNotNull($a);
    }

    public function test_enregistrement_d_un_paiement_par_la_modale_et_refus_du_sur_paiement()
    {
        $this->actingAs($this->adminFacturation());
        $facture = $this->factureEmise();
        $url = route('admin.facturation.paiements.store', $facture);
        $base = ['date_paiement' => today()->toDateString(), 'mode' => 'mobile_money', 'reference' => 'MTN-1'];

        $this->post($url, $base + ['montant' => '60000'])->assertRedirect(route('admin.facturation.documents.show', $facture));
        $this->assertSame('partiellement_payee', $facture->fresh()->statut);

        $this->from(route('admin.facturation.documents.show', $facture))->post($url, $base + ['montant' => '60000'])
            ->assertSessionHas('error', fn ($m) => str_contains($m, 'dépasse le solde'));
        $this->post($url, $base + ['montant' => '10.5'])->assertSessionHasErrors('montant');
        $this->post($url, array_merge($base, ['montant' => '1000', 'mode' => 'troc']))->assertSessionHasErrors('mode');
        $this->post($url, ['montant' => '1000', 'date_paiement' => today()->addDay()->toDateString(), 'mode' => 'especes'])->assertSessionHasErrors('date_paiement');
        $this->assertSame(60000, $facture->fresh()->montant_paye);

        $this->post($url, $base + ['montant' => '58000'])->assertSessionHasNoErrors();
        $this->assertSame('payee', $facture->fresh()->statut);
        $this->get(route('admin.facturation.documents.show', $facture))->assertOk()->assertSee('MTN-1');
    }

    public function test_avoir_par_http_total_puis_emission()
    {
        $this->actingAs($this->adminFacturation());
        $facture = $this->factureEmise();

        $this->post(route('admin.facturation.documents.avoir', $facture), ['type' => 'total'])->assertSessionHasErrors('motif');
        $this->post(route('admin.facturation.documents.avoir', $facture), ['type' => 'total', 'motif' => 'Annulation'])->assertRedirect();
        $avoir = Document::where('type', 'avoir')->firstOrFail();
        $this->post(route('admin.facturation.documents.emettre', $avoir))->assertRedirect();

        $this->assertSame('annulee', $facture->fresh()->statut);
        $this->get(route('admin.facturation.documents.show', $avoir))->assertOk()->assertSee($facture->numero)->assertSee('Annulation');
    }

    public function test_envoi_par_email_avec_pdf_joint_et_lien_signe()
    {
        Mail::fake();
        $this->actingAs($this->adminFacturation());
        $facture = $this->factureEmise();

        $this->post(route('admin.facturation.documents.envoyer', $facture))->assertSessionHas('success');

        Mail::assertQueued(DocumentMail::class, function (DocumentMail $m) use ($facture) {
            $m->build();
            $rendu = view('emails.document', $m->buildViewData())->render();

            return $m->hasTo('client@exemple.test')
                && count($m->rawAttachments) === 1
                && $m->rawAttachments[0]['name'] === $facture->numero . '.pdf'
                && str_starts_with($m->rawAttachments[0]['data'], '%PDF')
                && str_contains($rendu, 'signature=') && str_contains($rendu, $facture->numero);
        });
        $this->assertContains('envoi', $facture->journal()->pluck('action')->all());
    }

    public function test_envoi_sans_adresse_email_ou_d_un_brouillon_est_refuse()
    {
        Mail::fake();
        $this->actingAs($this->adminFacturation());
        $sansEmail = app(\App\Services\Facturation\DocumentService::class)->emettre($this->brouillon(Document::FACTURE, null, ['client_email' => null]), null);

        $this->from(route('admin.facturation.documents.show', $sansEmail))->post(route('admin.facturation.documents.envoyer', $sansEmail))->assertSessionHas('error');
        $this->postJson(route('admin.facturation.documents.envoyer', $this->brouillon()))->assertForbidden();
        Mail::assertNothingQueued();
    }

    public function test_relance_d_une_facture_impayee_cree_une_relance_crm_sans_doublon()
    {
        Mail::fake();
        $this->actingAs($this->adminFacturation());
        $client = Client::factory()->create(['telephone' => '+22961000000']);
        $facture = app(\App\Services\Facturation\DocumentService::class)->emettre($this->brouillon(Document::FACTURE, null, ['client_id' => $client->id, 'client_telephone' => '+22961000000']), null);

        $this->post(route('admin.facturation.documents.relancer', [$facture, 'whatsapp']))->assertSessionHas('success');
        $this->post(route('admin.facturation.documents.relancer', [$facture, 'whatsapp']));

        $this->assertSame(1, Relance::where('client_id', $client->id)->where('statut', 'a_faire')->count());
        $relance = Relance::first();
        $this->assertSame('whatsapp', $relance->canal);
        $this->assertStringContainsString($facture->numero, $relance->message);
        $this->assertStringContainsString('signature=', $relance->message);

        $this->post(route('admin.facturation.documents.relancer', [$facture, 'email']))->assertSessionHas('success');
        Mail::assertQueued(DocumentMail::class, fn (DocumentMail $m) => $m->mode === 'relance');
        $this->assertSame(1, $client->interactions()->where('type', 'email')->count());
    }

    public function test_une_facture_soldee_ne_peut_pas_etre_relancee()
    {
        $this->actingAs($this->adminFacturation());
        $facture = $this->factureEmise();
        app(PaymentService::class)->enregistrer($facture, ['montant' => 118000, 'date_paiement' => today()->toDateString(), 'mode' => 'especes'], null);

        $this->from(route('admin.facturation.documents.show', $facture->fresh()))->post(route('admin.facturation.documents.relancer', [$facture, 'email']))->assertSessionHas('error');
    }

    public function test_page_document_affiche_le_lien_whatsapp_prerempli()
    {
        $this->actingAs($this->adminFacturation());
        $facture = $this->factureEmise();

        $html = $this->get(route('admin.facturation.documents.show', $facture))->getContent();
        $this->assertMatchesRegularExpression('#https://wa\.me/22901000000\?text=#', $html);
    }

    public function test_recherche_clients_et_produits_pour_l_editeur()
    {
        Client::factory()->create(['nom' => 'Alpha Entreprise', 'email' => 'alpha@exemple.test']);
        $this->actingAs($this->adminFacturation());

        $this->getJson(route('admin.facturation.recherche.clients', ['q' => 'Alpha']))->assertOk()->assertJsonPath('results.0.nom', 'Alpha Entreprise');
        $this->getJson(route('admin.facturation.recherche.produits', ['q' => 'introuvable-xyz']))->assertOk()->assertJsonPath('results', []);
    }

    public function test_enregistrement_des_parametres_et_validation()
    {
        $this->actingAs($this->adminFacturation());
        $valides = [
            'raison_sociale' => 'ADJIA Test', 'adresse' => 'Abomey-Calavi', 'ifu' => '0000000000000', 'tva_active' => '0', 'tva_taux' => '18',
            'mention_sans_tva' => 'TVA non applicable', 'delai_echeance_jours' => '15', 'validite_devis_jours' => '20', 'lien_validite_jours' => '10',
            'prefixe_devis' => 'DV', 'prefixe_facture' => 'FA', 'prefixe_avoir' => 'AV', 'mention_pro_forma' => 'Mention personnalisée de test.',
        ];

        $this->put(route('admin.facturation.parametres.update'), array_merge($valides, ['prefixe_facture' => 'DV', 'tva_taux' => 'abc']))->assertSessionHasErrors(['prefixe_facture', 'tva_taux']);
        $this->put(route('admin.facturation.parametres.update'), $valides)->assertRedirect()->assertSessionHasNoErrors();

        $p = app(\App\Services\Facturation\Parametres::class);
        $this->assertFalse($p->tvaActive());
        $this->assertSame('FA', $p->prefixe('facture'));
        $this->assertSame('0', $p->tauxTva());
        $this->assertSame('0000000000000', $p->get('ifu'));
    }
}
