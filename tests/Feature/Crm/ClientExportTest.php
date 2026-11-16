<?php

namespace Tests\Feature\Crm;

class ClientExportTest extends CrmTestCase
{
    private function contenu($reponse): string
    {
        return $reponse->streamedContent();
    }

    public function test_export_avec_bom_entetes_francais_et_separateur_point_virgule()
    {
        $this->client(['nom' => 'Awa Export', 'telephone' => '+22901000001', 'email' => 'awa@exemple.test', 'statut' => 'actif', 'source' => 'boutique', 'etiquettes' => []]);
        $this->actingAs($this->superAdmin());

        $reponse = $this->get(route('admin.crm.clients.export'))->assertOk();
        $reponse->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('attachment; filename=clients-crm-', $reponse->headers->get('Content-Disposition'));

        $csv = $this->contenu($reponse);
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $lignes = explode("\n", trim(substr($csv, 3)));
        $this->assertStringStartsWith('Nom;Entreprise;Téléphone;WhatsApp;E-mail;', $lignes[0]);
        $this->assertMatchesRegularExpression('/^"?Awa Export"?;/', $lignes[1]);
        $this->assertStringContainsString(';Boutique;Actif;', $lignes[1]);
        $this->assertStringContainsString('+22901000001', $lignes[1]); // numéro international non préfixé
    }

    public function test_export_respecte_les_filtres()
    {
        $this->client(['nom' => 'Garde Moi', 'statut' => 'actif']);
        $this->client(['nom' => 'Pas Moi', 'statut' => 'perdu']);
        $this->actingAs($this->superAdmin());

        $csv = $this->contenu($this->get(route('admin.crm.clients.export', ['statut' => 'actif'])));

        $this->assertStringContainsString('Garde Moi', $csv);
        $this->assertStringNotContainsString('Pas Moi', $csv);
    }

    public function test_export_protege_contre_l_injection_de_formules()
    {
        $this->client(['nom' => '=HYPERLINK("http://x")', 'entreprise' => '+SUM(1+1)', 'ville' => '-2+3', 'notes' => '@cmd', 'email' => null, 'telephone' => null]);
        $this->actingAs($this->superAdmin());

        $csv = $this->contenu($this->get(route('admin.crm.clients.export')));

        $this->assertStringContainsString("\"'=HYPERLINK(\"\"http://x\"\")\"", $csv);
        $this->assertStringContainsString("'+SUM(1+1)", $csv);
        $this->assertStringContainsString("'-2+3", $csv);
        $this->assertStringContainsString("'@cmd", $csv);
        $this->assertDoesNotMatchRegularExpression('/(^|;)"?[=@]/m', substr($csv, 3 + strpos(substr($csv, 3), "\n")));
    }
}
