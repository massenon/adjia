<?php

namespace Tests\Feature\Crm;

use App\Models\Crm\Client;
use Illuminate\Http\UploadedFile;

class ClientImportTest extends CrmTestCase
{
    private const ENTETE = "Nom;Entreprise;Téléphone;WhatsApp;E-mail;Adresse;Ville;Source;Statut;Étiquettes;Notes;Consentement newsletter\n";

    private function csv(string $corps, string $nom = 'clients.csv', string $mime = 'text/csv'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($nom, $corps)->mimeType($mime);
    }

    private function importer(UploadedFile $fichier, array $extra = [])
    {
        return $this->postJson(route('admin.crm.clients.import'), ['fichier' => $fichier] + $extra);
    }

    public function test_import_valide_cree_les_clients_et_accepte_les_libelles_francais()
    {
        $this->actingAs($admin = $this->superAdmin());
        $corps = self::ENTETE
            . "Awa Un;Société A;+22901000011;;awa1@exemple.test;;Cotonou;Site web;Actif;vip|devis;;Oui\n"
            . "Bako Deux;;01000012;;;;Parakou;appel;prospect;;;Non\n";

        $this->importer($this->csv($corps))->assertOk()->assertJsonPath('crees', 2);

        $this->assertDatabaseCount('crm_clients', 2);
        $awa = Client::where('nom', 'Awa Un')->first();
        $this->assertSame('site', $awa->source);
        $this->assertSame('actif', $awa->statut);
        $this->assertSame(['vip', 'devis'], $awa->etiquettes);
        $this->assertTrue($awa->consentement_newsletter);
        $this->assertSame($admin->id, $awa->responsable_id);
        $this->assertSame('01000012', Client::where('nom', 'Bako Deux')->value('telephone'));
    }

    public function test_doublons_en_base_et_dans_le_fichier_sont_ignores_avec_numero_de_ligne()
    {
        $this->client(['telephone' => '+22901000011', 'email' => 'existant@exemple.test']);
        $this->actingAs($this->superAdmin());
        $corps = self::ENTETE
            . "Doublon tel;;+229 01 00 00 11;;;;;;;;;\n"          // ligne 2 : téléphone en base
            . "Doublon mail;;;;EXISTANT@exemple.test;;;;;;;\n"       // ligne 3 : e-mail en base
            . "Nouveau;;+22901000099;;nouveau@exemple.test;;;;;;;\n" // ligne 4 : créé
            . "Répété;;+22901000099;;;;;;;;;\n";                     // ligne 5 : doublon dans le fichier

        $rapport = $this->importer($this->csv($corps))->assertOk()->assertJsonPath('crees', 1);

        $this->assertDatabaseCount('crm_clients', 2);
        $html = $rapport->json('html');
        $this->assertStringContainsString('Ligne 2 : Doublon : téléphone déjà enregistré', $html);
        $this->assertStringContainsString('Ligne 3 : Doublon : e-mail déjà enregistré', $html);
        $this->assertStringContainsString('Ligne 5 : Doublon dans le fichier', $html);
    }

    public function test_lignes_invalides_signalees_sans_bloquer_les_autres()
    {
        $this->actingAs($this->superAdmin());
        $corps = self::ENTETE
            . ";;;;;;;;;;;\n"                                          // ligne vide ignorée
            . "Valide;;+22901000021;;;;;;;;;\n"                         // ligne 3
            . ";;+22901000022;;;;;;;;;\n"                               // ligne 4 : nom manquant
            . "Mauvais mail;;;;pas-un-mail;;;;;;;\n"                    // ligne 5
            . "Mauvaise source;;;;;;;Telepathie;;;;\n";                 // ligne 6

        $reponse = $this->importer($this->csv($corps))->assertOk()->assertJsonPath('crees', 1);

        $html = $reponse->json('html');
        $this->assertStringContainsString('Ligne 4 :', $html);
        $this->assertStringContainsString('Ligne 5 :', $html);
        $this->assertStringContainsString('Ligne 6 :', $html);
        $this->assertStringNotContainsString('Ligne 2 :', $html);
        $this->assertSame(['Valide'], Client::pluck('nom')->all());
    }

    public function test_option_tout_annuler_n_enregistre_rien_en_cas_d_erreur()
    {
        $this->actingAs($this->superAdmin());
        $corps = self::ENTETE . "Valide;;+22901000031;;;;;;;;;\n;;;;;;;;;;;\nSans mail;;;;mauvais;;;;;;;\n";

        $this->importer($this->csv($corps), ['tout_annuler' => '1'])->assertOk()->assertJsonPath('crees', 0);

        $this->assertDatabaseCount('crm_clients', 0);
    }

    public function test_mauvais_type_de_fichier_refuse()
    {
        $this->actingAs($this->superAdmin());

        $this->importer(UploadedFile::fake()->create('virus.pdf', 10, 'application/pdf'))
            ->assertStatus(422)->assertJsonValidationErrors(['fichier']);
        $this->importer($this->csv("<?php echo 1;", 'script.php', 'application/x-php'))
            ->assertStatus(422)->assertJsonValidationErrors(['fichier']);

        $this->assertDatabaseCount('crm_clients', 0);
    }

    public function test_fichier_trop_volumineux_refuse()
    {
        $this->actingAs($this->superAdmin());
        config(['crm.import.taille_max_ko' => 1]);

        $this->importer(UploadedFile::fake()->create('gros.csv', 5, 'text/csv'))
            ->assertStatus(422)->assertJsonValidationErrors(['fichier']);
    }

    public function test_colonne_nom_obligatoire_et_fichier_windows_1252_accepte()
    {
        $this->actingAs($this->superAdmin());

        $this->importer($this->csv("Ville;Notes\nCotonou;x\n"))->assertStatus(422)->assertJsonValidationErrors(['fichier']);

        $latin = mb_convert_encoding(self::ENTETE . "Éloïse Ñ;;+22901000041;;;;;;;;;\n", 'Windows-1252', 'UTF-8');
        $this->importer($this->csv($latin))->assertOk()->assertJsonPath('crees', 1);
        $this->assertSame('Éloïse Ñ', Client::first()->nom);
    }

    public function test_le_modele_telechargeable_est_reimportable()
    {
        $this->actingAs($this->superAdmin());

        $reponse = $this->get(route('admin.crm.clients.import.modele'))->assertOk();
        $modele = $reponse->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF" . 'Nom;Entreprise;Téléphone;WhatsApp;E-mail;', $modele);

        $this->importer($this->csv($modele))->assertOk()->assertJsonPath('crees', 1);
    }

    public function test_les_donnees_importees_sont_neutralisees_a_l_export()
    {
        $this->actingAs($this->superAdmin());
        $this->importer($this->csv(self::ENTETE . "=2+5;;;;;;;;;;;\n"))->assertOk()->assertJsonPath('crees', 1);

        $this->assertStringContainsString("'=2+5", $this->get(route('admin.crm.clients.export'))->streamedContent());
    }
}
