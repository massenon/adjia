<?php

namespace Tests\Feature\Crm;

class ClientFiltreTest extends CrmTestCase
{
    public function test_filtre_par_statut_et_compteurs_des_onglets()
    {
        $this->client(['nom' => 'Alpha Prospect', 'statut' => 'prospect']);
        $this->client(['nom' => 'Bravo Prospect', 'statut' => 'prospect']);
        $this->client(['nom' => 'Charlie Actif', 'statut' => 'actif']);
        $this->actingAs($this->superAdmin());

        $vue = $this->capturerVue('admin.pages.crm.clients.index');
        $this->get(route('admin.crm.clients.index', ['statut' => 'actif']))->assertOk()
            ->assertSee('Charlie Actif')->assertDontSee('Alpha Prospect');
        $this->assertSame(3, $vue['total']);
        $this->assertSame(2, $vue['compteurs']['prospect']);
        $this->assertSame(1, $vue['compteurs']['actif']);
    }

    public function test_recherche_tri_et_pagination()
    {
        foreach (range(1, 20) as $i) {
            $this->client(['nom' => sprintf('Client %02d', $i), 'ville' => $i === 7 ? 'Parakou' : 'Cotonou']);
        }
        $this->actingAs($this->superAdmin());

        $vue = $this->capturerVue('admin.pages.crm.clients.index');
        $this->get(route('admin.crm.clients.index', ['q' => 'Parakou']))->assertOk();
        $this->assertSame(1, $vue['clients']->total());

        $this->get(route('admin.crm.clients.index', ['tri' => 'nom', 'sens' => 'asc']))->assertOk();
        $page = $vue['clients'];
        $this->assertSame(15, $page->count());
        $this->assertSame(20, $page->total());
        $this->assertSame('Client 01', $page->first()->nom);
    }

    public function test_parametres_de_filtre_invalides_sont_ignores_sans_erreur()
    {
        $this->client();
        $this->actingAs($this->superAdmin());

        $this->get(route('admin.crm.clients.index', ['tri' => 'password; DROP TABLE x', 'sens' => ['a'], 'statut' => ['x'], 'q' => ['y']]))
            ->assertOk();
    }
}
