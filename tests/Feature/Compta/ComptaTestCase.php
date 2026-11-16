<?php

namespace Tests\Feature\Compta;

use App\Models\Compta\Compte;
use App\Models\Compta\Ecriture;
use App\Models\Compta\Exercice;
use App\Models\Crm\Client;
use App\Models\Facturation\Document;
use App\Models\User;
use App\Services\Compta\AccountMapping;
use App\Services\Compta\Comptabilisation;
use App\Services\Compta\ExerciceService;
use App\Services\Compta\JournalEntryService;
use App\Services\Facturation\DocumentService;
use App\Services\Facturation\PaymentService;
use Database\Seeders\ComptaDefaultsSeeder;
use Database\Seeders\ComptaPermissionsSeeder;
use Database\Seeders\ComptaPlanComptableSeeder;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;
use Tests\Feature\Caisse\CaisseTestCase;

/** Base des tests de comptabilité : plan SYSCOHADA importé, journaux et correspondances par défaut, administrateur « Super Admin ». */
abstract class ComptaTestCase extends CaisseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Comptabilisation::reinitialiser();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->seed(ComptaPlanComptableSeeder::class);
        $this->seed(ComptaDefaultsSeeder::class);
        $this->seed(ComptaPermissionsSeeder::class);
        app(AccountMapping::class)->oublier();
    }

    protected function adminCompta(): User
    {
        return $this->caissier;
    }

    protected function exercice(?int $annee = null): Exercice
    {
        $annee ??= (int) today()->format('Y');

        return Exercice::whereDate('date_debut', $annee . '-01-01')->first()
            ?? app(ExerciceService::class)->ouvrir(\Carbon\Carbon::create($annee, 1, 1), \Carbon\Carbon::create($annee, 12, 31), null, null);
    }

    /** Écriture OD brouillon équilibrée (débit 6288 / crédit 5711) du montant donné. */
    protected function brouillon(int $montant = 10000, ?string $date = null): Ecriture
    {
        return app(JournalEntryService::class)->creerBrouillon([
            'journal' => 'OD', 'date_ecriture' => $date ?? today()->toDateString(), 'libelle' => 'Frais divers', 'piece' => 'P-1',
        ], [
            ['compte' => '6288', 'debit' => $montant, 'credit' => 0, 'libelle' => 'Frais'],
            ['compte' => '5711', 'debit' => 0, 'credit' => $montant, 'libelle' => 'Caisse'],
        ], null);
    }

    protected function valide(int $montant = 10000, ?string $date = null): Ecriture
    {
        $this->exercice();

        return app(JournalEntryService::class)->valider($this->brouillon($montant, $date), null);
    }

    protected function clientCompta(string $nom = 'Atelier Client'): Client
    {
        return $this->client(['nom' => $nom]);
    }

    /** Facture émise (100 000 HT, 118 000 TTC avec TVA 18 %) pour un client du CRM. */
    protected function factureComptable(?array $lignes = null, array $entete = []): Document
    {
        $client = $this->clientCompta();

        return app(DocumentService::class)->emettre(
            app(DocumentService::class)->enregistrer(null, Document::FACTURE, $entete + ['client_id' => $client->id, 'client_nom' => $client->nom], $lignes ?? [$this->ligneFacture()], null),
            null
        );
    }

    protected function ligneFacture(array $surcharge = []): array
    {
        return $surcharge + ['designation' => 'Enseigne lumineuse', 'quantite' => '1', 'unite' => 'unité', 'prix_unitaire' => 100000, 'remise' => 0, 'tva_taux' => '18'];
    }

    protected function payerFacture(Document $facture, int $montant, string $mode = 'mobile_money')
    {
        return app(PaymentService::class)->enregistrer($facture, ['montant' => $montant, 'date_paiement' => today()->toDateString(), 'mode' => $mode], null);
    }

    /** Solde (débit − crédit) d'un compte, sur les écritures validées. */
    protected function solde(string $code): int
    {
        $compte = Compte::where('code', $code)->firstOrFail();

        return (int) DB::table('compta_lignes AS l')->join('compta_ecritures AS e', 'e.id', '=', 'l.ecriture_id')
            ->where('e.statut', Ecriture::VALIDEE)->where('l.compte_id', $compte->id)->selectRaw('COALESCE(SUM(l.debit - l.credit), 0) AS s')->value('s');
    }
}
