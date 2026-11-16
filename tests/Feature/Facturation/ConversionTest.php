<?php

namespace Tests\Feature\Facturation;

use App\Exceptions\Facturation\FacturationException;
use App\Models\Admin\Order;
use App\Models\Admin\OrderDetails;
use App\Models\Admin\Product;
use App\Models\Crm\Client;
use App\Models\Crm\Opportunite;
use App\Models\DevisDemande;
use App\Models\Facturation\Document;
use App\Services\Facturation\DocumentService;
use App\Services\Facturation\InvoiceFactory;

class ConversionTest extends FacturationTestCase
{
    public function test_un_devis_accepte_devient_une_facture_copie_figee()
    {
        $service = app(DocumentService::class);
        $devis = $service->emettre($this->brouillon(Document::DEVIS, [$this->ligne(['designation' => 'Enseigne', 'quantite' => '2', 'prix_unitaire' => 50000, 'remise' => '10'])]), null);
        $devis = $service->changerStatutDevis($devis, 'accepte', null);

        $facture = app(InvoiceFactory::class)->factureDepuisDevis($devis, null);

        $this->assertSame(Document::FACTURE, $facture->type);
        $this->assertTrue($facture->estBrouillon());
        $this->assertSame($devis->id, $facture->parent_id);
        $this->assertSame($devis->total_ttc, $facture->total_ttc);
        $this->assertSame('Enseigne', $facture->lignes->first()->designation);
        $this->assertSame('Client Test', $facture->client_nom);

        // Copie figée : modifier le brouillon de facture ne touche pas le devis.
        $service->enregistrer($facture, 'facture', ['client_nom' => 'Client Test'], [$this->ligne(['prix_unitaire' => 1])], null);
        $this->assertSame(90000, $devis->fresh()->total_ht);
    }

    public function test_conversion_refusee_si_devis_non_accepte_ou_deja_converti()
    {
        $factory = app(InvoiceFactory::class);
        $envoye = $this->devisEnvoye();
        try {
            $factory->factureDepuisDevis($envoye, null);
            $this->fail('Un devis non accepté a été converti.');
        } catch (FacturationException) {
        }

        $accepte = app(DocumentService::class)->changerStatutDevis($envoye, 'accepte', null);
        $factory->factureDepuisDevis($accepte, null);
        $this->expectException(FacturationException::class);
        $this->expectExceptionMessage('déjà été converti');
        $factory->factureDepuisDevis($accepte, null);
    }

    public function test_un_devis_expire_ne_peut_pas_etre_accepte()
    {
        $service = app(DocumentService::class);
        $devis = $service->emettre($this->brouillon(Document::DEVIS, null, ['validite_jusqu_au' => today()->subDay()->toDateString()]), null);

        $this->assertSame(1, $service->expirerDevis());
        $this->assertSame('expire', $devis->fresh()->statut);
        $this->expectException(FacturationException::class);
        $service->changerStatutDevis($devis->fresh(), 'accepte', null);
    }

    public function test_l_acceptation_fait_avancer_l_opportunite_du_crm()
    {
        $client = Client::factory()->create();
        $opp = Opportunite::factory()->create(['client_id' => $client->id, 'etape' => 'nouveau', 'montant' => 0]);
        $service = app(DocumentService::class);
        $devis = $service->emettre($this->brouillon(Document::DEVIS, null, ['opportunite_id' => $opp->id, 'client_id' => $client->id]), null);

        $this->assertSame('devis_envoye', $opp->fresh()->etape);
        $this->assertSame(118000, $opp->fresh()->montant);

        $service->changerStatutDevis($devis, 'accepte', null);
        $this->assertSame('gagne', $opp->fresh()->etape);
    }

    public function test_facture_depuis_une_commande_de_la_boutique()
    {
        $client = Client::factory()->create(['email' => 'acheteur@exemple.test']);
        $commande = Order::forceCreate([
            'Order_Number' => 'CMD-1001', 'billing_address' => json_encode(['name' => 'Acheteur Test', 'email' => 'acheteur@exemple.test', 'phone' => '+22960000000', 'street' => 'Rue 12']),
            'Coupon_Amount' => 2000, 'Delivery_Charge' => 3000, 'Sub_Total' => 50000, 'Tax' => 0, 'Grand_Total' => 51000,
        ]);
        OrderDetails::forceCreate(['Order_Id' => $commande->id, 'Product_Name' => 'Mug personnalisé', 'Size' => '30 cl', 'Price' => 12500, 'Quantity' => 4, 'Total_Price' => 50000]);
        $this->parametres(['tva_active' => '0']);

        $facture = app(InvoiceFactory::class)->factureDepuisCommande($commande, null);

        $this->assertSame(Document::FACTURE, $facture->type);
        $this->assertSame($commande->id, $facture->order_id);
        $this->assertSame($client->id, $facture->client_id);
        $this->assertSame('Acheteur Test', $facture->client_nom);
        $this->assertCount(3, $facture->lignes);
        $this->assertSame(['Mug personnalisé', 'Frais de livraison', 'Réduction (code promo)'], $facture->lignes->pluck('designation')->all());
        $this->assertSame(51000, $facture->total_ttc);
        $this->assertSame(-2000, $facture->lignes->last()->prix_unitaire);
        $this->assertStringNotContainsString('diffère', (string) $facture->notes);

        $this->expectException(FacturationException::class);
        app(InvoiceFactory::class)->factureDepuisCommande($commande, null);
    }

    public function test_facture_depuis_commande_signale_un_ecart_avec_le_total_paye()
    {
        $commande = Order::forceCreate(['Order_Number' => 'CMD-1002', 'Sub_Total' => 10000, 'Grand_Total' => 10000]);
        OrderDetails::forceCreate(['Order_Id' => $commande->id, 'Product_Name' => 'Autocollants', 'Price' => 10000, 'Quantity' => 1, 'Total_Price' => 10000]);

        $facture = app(InvoiceFactory::class)->factureDepuisCommande($commande, null); // TVA 18 % : 11 800 au lieu de 10 000

        $this->assertSame(11800, $facture->total_ttc);
        $this->assertStringContainsString('diffère', $facture->notes);
    }

    public function test_devis_depuis_demande_opportunite_et_produit()
    {
        $client = Client::factory()->create();
        $factory = app(InvoiceFactory::class);

        $opp = Opportunite::factory()->create(['client_id' => $client->id, 'titre' => 'Habillage véhicule', 'montant' => 250000]);
        $devisOpp = $factory->devisDepuisOpportunite($opp, null);
        $this->assertSame($opp->id, $devisOpp->opportunite_id);
        $this->assertSame($client->id, $devisOpp->client_id);
        $this->assertSame(250000, $devisOpp->total_ht);

        $demande = DevisDemande::create(['client_id' => $client->id, 'opportunite_id' => $opp->id, 'service' => 'autre', 'produit' => 'Bâche 3x2 m', 'dimensions' => '3 x 2 m']);
        $devisDemande = $factory->devisDepuisDemande($demande, null);
        $this->assertSame($demande->id, $devisDemande->devis_demande_id);
        $this->assertSame('Bâche 3x2 m', $devisDemande->lignes->first()->designation);
        $this->assertStringContainsString('3 x 2 m', $devisDemande->lignes->first()->description);
        try {
            $factory->devisDepuisDemande($demande, null);
            $this->fail('Deux devis pour la même demande.');
        } catch (FacturationException) {
        }

        $produit = Product::forceCreate([
            'en_Product_Name' => 'Tasse', 'fr_Product_Name' => 'Tasse sublimée', 'en_Product_Slug' => 'tasse-x', 'en_About' => '-', 'fr_About' => '-', 'Price' => '3500.00', 'Discount_Price' => '3000.00',
            'Primary_Image' => 'x.png', 'en_Description' => '-', 'fr_Description' => '-', 'en_ShippingReturn' => '-', 'fr_ShippingReturn' => '-', 'en_AdditionalInformation' => '-', 'fr_AdditionalInformation' => '-', 'Voucher' => '-',
        ]);
        $devisProduit = $factory->devisDepuisProduit($produit, $client, null);
        $this->assertSame($produit->id, $devisProduit->lignes->first()->produit_id);
        $this->assertSame(3000, $devisProduit->lignes->first()->prix_unitaire);
        $this->assertSame($client->nom, $devisProduit->client_nom);
    }

    public function test_dupliquer_cree_un_brouillon_independant()
    {
        $facture = $this->factureEmise();
        $copie = app(DocumentService::class)->dupliquer($facture, null);

        $this->assertTrue($copie->estBrouillon());
        $this->assertNull($copie->numero);
        $this->assertNull($copie->parent_id);
        $this->assertNotSame($facture->id, $copie->id);
        $this->assertSame($facture->total_ttc, $copie->total_ttc);
        $this->assertSame($facture->lignes->first()->designation, $copie->lignes->first()->designation);
    }
}
