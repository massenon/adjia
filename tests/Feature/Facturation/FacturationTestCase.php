<?php

namespace Tests\Feature\Facturation;

use App\Models\Facturation\Document;
use App\Models\User;
use App\Services\Facturation\DocumentService;
use App\Services\Facturation\Parametres;
use Database\Seeders\FacturationPermissionsSeeder;
use Spatie\Permission\PermissionRegistrar;
use Tests\Feature\Crm\CrmTestCase;

/** Base des tests de facturation : base *_test remise à zéro, administrateur « Super Admin » avec les permissions du module. */
abstract class FacturationTestCase extends CrmTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    protected function adminFacturation(): User
    {
        $this->seed(FacturationPermissionsSeeder::class);

        return $this->superAdmin();
    }

    /** @param array<int, array<string, mixed>>|null $lignes */
    protected function brouillon(string $type = Document::FACTURE, ?array $lignes = null, array $entete = []): Document
    {
        return app(DocumentService::class)->enregistrer(null, $type, $entete + ['client_nom' => 'Client Test', 'client_email' => 'client@exemple.test', 'client_telephone' => '+22901000000'], $lignes ?? [$this->ligne()], null);
    }

    protected function ligne(array $surcharge = []): array
    {
        return $surcharge + ['designation' => 'Enseigne lumineuse', 'quantite' => '1', 'unite' => 'unité', 'prix_unitaire' => 100000, 'remise' => 0, 'tva_taux' => '18'];
    }

    /** Facture émise de 100 000 FCFA HT (TVA 18 % : 118 000 FCFA TTC). */
    protected function factureEmise(?array $lignes = null): Document
    {
        return app(DocumentService::class)->emettre($this->brouillon(Document::FACTURE, $lignes), null);
    }

    protected function devisEnvoye(): Document
    {
        return app(DocumentService::class)->emettre($this->brouillon(Document::DEVIS), null);
    }

    protected function parametres(array $valeurs): void
    {
        app(Parametres::class)->enregistrer($valeurs);
    }
}
