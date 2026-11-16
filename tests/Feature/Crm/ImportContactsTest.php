<?php

namespace Tests\Feature\Crm;

use App\Models\Crm\Client;
use App\Models\Crm\Interaction;
use App\Models\Crm\Opportunite;
use App\Models\Crm\Relance;
use App\Services\Crm\ContactImporter;
use Illuminate\Support\Facades\DB;

/** Données 100 % fictives (domaine exemple.test, numéros +22900...). */
class ImportContactsTest extends CrmTestCase
{
    private function message(array $a = []): int
    {
        return DB::table('contactuses')->insertGetId(array_merge([
            'FirstName' => 'Awa', 'LastName' => 'Test', 'Email' => 'awa@exemple.test',
            'ContactNumber' => '01 00 00 00 01', 'Message' => 'Bonjour, merci pour votre accueil.',
            'created_at' => '2025-03-10 10:00:00', 'updated_at' => '2025-03-10 10:00:00',
        ], $a));
    }

    public function test_normalisation_du_telephone_beninois(): void
    {
        $this->assertSame('+2290100000001', ContactImporter::normaliserTelephone('01 00 00 00 01'));
        $this->assertSame('+22997000001', ContactImporter::normaliserTelephone('97 00 00 01'));
        $this->assertSame('+2290100000001', ContactImporter::normaliserTelephone('00229 01 00 00 00 01'));
        $this->assertSame('+2290100000001', ContactImporter::normaliserTelephone('+229 01 00 00 00 01'));
        $this->assertSame('+2290100000001', ContactImporter::normaliserTelephone('2290100000001'));
        $this->assertSame('+33612345678', ContactImporter::normaliserTelephone('+33 6 12 34 56 78'));
        $this->assertNull(ContactImporter::normaliserTelephone('abc'));
        $this->assertNull(ContactImporter::normaliserTelephone(''));
    }

    public function test_classification_devis(): void
    {
        $this->assertTrue(ContactImporter::estDemandeDevis('Je voudrais un devis pour une enseigne lumineuse'));
        $this->assertTrue(ContactImporter::estDemandeDevis('Quel est le PRIX des trophées ?'));
        $this->assertTrue(ContactImporter::estDemandeDevis('Impression de 50 plaques gravées'));
        $this->assertFalse(ContactImporter::estDemandeDevis('Bonjour, bonne année à toute l’équipe.'));
    }

    public function test_detection_spam(): void
    {
        $this->assertTrue(ContactImporter::estSpam('Visitez https://exemple.test/a et https://exemple.test/b'));
        $this->assertTrue(ContactImporter::estSpam('Découvrez ce site https://exemple.test/offre'));
        $this->assertTrue(ContactImporter::estSpam('Best SEO services and backlinks for your site'));
        $this->assertTrue(ContactImporter::estSpam('Привет, это автоматическое рекламное сообщение для вас'));
        // Un seul lien dans une vraie demande de devis reste accepté.
        $this->assertFalse(ContactImporter::estSpam('Devis pour une enseigne, voir le modèle https://exemple.test/modele'));
        $this->assertFalse(ContactImporter::estSpam('Bonjour, pouvez-vous me rappeler ?'));
    }

    public function test_message_devis_cree_client_interaction_opportunite_et_relance(): void
    {
        $this->message(['Message' => 'Bonjour, je voudrais un devis pour une enseigne lumineuse de 2 mètres. Merci de me rappeler.']);

        $this->artisan('crm:importer-contacts')->assertExitCode(0);

        $client = Client::firstOrFail();
        $this->assertSame('awa@exemple.test', $client->email);
        $this->assertSame('+2290100000001', $client->telephone);
        $this->assertSame('prospect', $client->statut);
        $this->assertSame('site', $client->source);
        $this->assertFalse($client->consentement_newsletter);
        $this->assertSame('2025-03-10 10:00:00', $client->derniere_interaction_at->format('Y-m-d H:i:s'));

        $interaction = Interaction::firstOrFail();
        $this->assertSame('email', $interaction->type);
        $this->assertSame('2025-03-10 10:00:00', $interaction->date_interaction->format('Y-m-d H:i:s'));

        $opp = Opportunite::firstOrFail();
        $this->assertSame('nouveau', $opp->etape);
        $this->assertSame(0, $opp->montant);
        $this->assertStringStartsWith('Demande de devis : ', $opp->titre);

        $relance = Relance::firstOrFail();
        $this->assertSame('a_faire', $relance->statut);
        $this->assertSame('whatsapp', $relance->canal);
        $this->assertTrue($relance->echeance->isFuture());
        $this->assertSame($opp->id, $relance->opportunite_id);
        $this->assertStringContainsString('ADJIA Company', $relance->message);
    }

    public function test_relance_par_email_sans_telephone_et_message_simple_sans_opportunite(): void
    {
        $this->message(['ContactNumber' => '', 'Email' => 'sans.tel@exemple.test', 'Message' => 'Quel est le tarif pour des badges ?']);
        $this->message(['Email' => 'simple@exemple.test', 'ContactNumber' => '01 00 00 00 02', 'Message' => 'Merci pour la rapidité de livraison.']);

        $this->artisan('crm:importer-contacts')->assertExitCode(0);

        $this->assertSame(2, Client::count());
        $this->assertSame(1, Opportunite::count());
        $this->assertSame('email', Relance::firstOrFail()->canal);
        $this->assertSame(2, Interaction::count());
    }

    public function test_fusion_des_doublons_par_email_et_par_telephone(): void
    {
        $this->message(['Email' => 'Awa@Exemple.test', 'ContactNumber' => '01 00 00 00 01', 'created_at' => '2025-01-01 08:00:00']);
        $this->message(['Email' => 'awa@exemple.test', 'ContactNumber' => '', 'Message' => 'Un deuxième message, merci.', 'created_at' => '2025-06-01 08:00:00']);
        // Sans e-mail valide : rattaché par le téléphone (écrit autrement).
        $this->message(['Email' => 'pas-un-email', 'ContactNumber' => '+229 01 00 00 00 01', 'Message' => 'Troisième message.', 'created_at' => '2025-02-01 08:00:00']);

        $this->artisan('crm:importer-contacts')->assertExitCode(0);

        $this->assertSame(1, Client::count());
        $this->assertSame(3, Interaction::count());
        $this->assertSame('2025-06-01 08:00:00', Client::first()->derniere_interaction_at->format('Y-m-d H:i:s'));
    }

    public function test_abonne_newsletter_consentement_et_fusion_avec_un_contact(): void
    {
        $this->message(['Email' => 'awa@exemple.test']);
        DB::table('subscribes')->insert([
            ['Subscribe' => 'AWA@exemple.test', 'created_at' => now(), 'updated_at' => now()],
            ['Subscribe' => 'abonne@exemple.test', 'created_at' => now(), 'updated_at' => now()],
            ['Subscribe' => 'invalide', 'created_at' => now(), 'updated_at' => now()],
        ]);

        $this->artisan('crm:importer-contacts')->assertExitCode(0);

        $this->assertSame(2, Client::count());
        $this->assertTrue(Client::where('email', 'awa@exemple.test')->first()->consentement_newsletter);
        $abonne = Client::where('email', 'abonne@exemple.test')->first();
        $this->assertTrue($abonne->consentement_newsletter);
        $this->assertSame('abonne', $abonne->nom);
    }

    public function test_pas_de_consentement_pour_un_simple_contact(): void
    {
        $this->message();
        $this->artisan('crm:importer-contacts')->assertExitCode(0);
        $this->assertSame(0, Client::where('consentement_newsletter', true)->count());
    }

    public function test_utilisateur_inscrit_devient_client_lie_au_compte(): void
    {
        $user = $this->creerUtilisateur(0);
        $this->artisan('crm:importer-contacts')->assertExitCode(0);

        $client = Client::where('email', $user->email)->firstOrFail();
        $this->assertSame($user->id, $client->user_id);
        $this->assertSame('prospect', $client->statut);

        // L'administrateur n'est pas importé.
        $this->creerUtilisateur(1);
        $this->artisan('crm:importer-contacts')->assertExitCode(0);
        $this->assertSame(1, Client::count());
    }

    public function test_spam_ignore_et_aucune_donnee_creee(): void
    {
        $this->message(['Message' => 'Super offre https://exemple.test/a https://exemple.test/b']);
        $this->message(['Email' => 'seo@exemple.test', 'Message' => 'We offer SEO and backlinks packages']);

        $this->artisan('crm:importer-contacts')->assertExitCode(0);

        $this->assertSame(0, Client::count());
        $this->assertSame(0, Interaction::count());
    }

    public function test_idempotence(): void
    {
        $this->message(['Message' => 'Devis pour des trophées svp']);
        $this->message(['Email' => 'b@exemple.test', 'ContactNumber' => '01 00 00 00 03', 'Message' => 'Bonjour.']);
        DB::table('subscribes')->insert(['Subscribe' => 'c@exemple.test', 'created_at' => now(), 'updated_at' => now()]);
        $this->creerUtilisateur(0);

        $this->artisan('crm:importer-contacts')->assertExitCode(0);
        $total = [Client::count(), Interaction::count(), Opportunite::count(), Relance::count()];
        $this->assertSame([4, 2, 1, 1], $total);

        $this->artisan('crm:importer-contacts')->assertExitCode(0);
        $this->assertSame($total, [Client::count(), Interaction::count(), Opportunite::count(), Relance::count()]);
    }

    public function test_dry_run_ne_modifie_rien_et_limit_borne_la_lecture(): void
    {
        $this->message();
        $this->message(['Email' => 'b@exemple.test', 'ContactNumber' => '01 00 00 00 03']);

        $this->artisan('crm:importer-contacts --dry-run')->assertExitCode(0);
        $this->assertSame(0, Client::count());
        $this->assertSame(0, Interaction::count());

        $this->artisan('crm:importer-contacts --limit=1')->assertExitCode(0);
        $this->assertSame(1, Client::count());
    }
}
