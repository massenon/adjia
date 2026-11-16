<?php

namespace Tests\Feature\Admin;

use App\Support\Admin\Menu;
use Illuminate\Http\Request;
use Tests\Feature\Crm\CrmTestCase;

/**
 * Tests de fumée du panneau d'administration : écrans clés accessibles à un admin,
 * refusés (redirection) aux anonymes et aux comptes non administrateurs ; menu et traduction française.
 */
class AdminSmokeTest extends CrmTestCase
{
    /** @return list<string> */
    private function ecrans(): array
    {
        return [
            'admin.dashboard',
            'admin.product',
            'admin.category',
            'admin.brand',
            'admin.coupon',
            'admin.reviews.index',
            'admin.emails.preview',
            'admin.click_stats',
            'admin.crm.dashboard',
            'admin.crm.clients.index',
            'admin.crm.opportunites.index',
            'admin.crm.relances.index',
            'admin.facturation.dashboard',
            'admin.compta.dashboard',
            'admin.general.settings',
            'admin.blog',
            'admin.pages',
        ];
    }

    public function test_les_ecrans_cles_repondent_200_pour_un_admin_en_francais()
    {
        $this->superAdmin();
        $this->actingAs($this->adminAvec([
            'crm-list', 'crm-dashboard', 'facturation-dashboard', 'compta-voir', 'crm-client-list', 'crm-opportunite-list', 'crm-relance-list',
            'product-list', 'category-list', 'brand-list', 'coupon-list', 'cms-list', 'blog-list', 'menu-list',
        ]));

        foreach ($this->ecrans() as $nom) {
            $reponse = $this->get(route($nom));
            $this->assertSame(200, $reponse->status(), "Écran $nom");
            $reponse->assertSee('<html lang="fr">', false);
            $reponse->assertSee('id="adm-menu"', false);
            $reponse->assertSee('Marketing et SEO');
        }
        $this->assertSame('fr', app()->getLocale());
    }

    public function test_le_tableau_de_bord_affiche_les_kpis_et_la_mention_search_console()
    {
        $this->actingAs($this->superAdmin());

        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Chiffre d’affaires')
            ->assertSee('Panier moyen')
            ->assertSee('Google Search Console');
    }

    public function test_anonymes_et_non_admins_sont_redirigent()
    {
        foreach ($this->ecrans() as $nom) {
            $this->get(route($nom))->assertRedirect(route('login'));
        }

        $this->actingAs($this->creerUtilisateur(0));
        foreach ($this->ecrans() as $nom) {
            $this->get(route($nom))->assertRedirect(route('front'));
        }
    }

    public function test_le_menu_respecte_les_permissions()
    {
        $limite = $this->adminAvec(['crm-client-list']);
        $groupes = collect((new Menu())->build($limite, Request::create('/admin/dashboard')));
        $libelles = $groupes->pluck('label')->all();

        $this->assertContains('Tableau de bord', $libelles);
        $this->assertContains('CRM', $libelles);
        $this->assertNotContains('Boutique', $libelles);
        $this->assertNotContains('Ventes', $libelles);

        $crm = $groupes->firstWhere('label', 'CRM');
        $this->assertSame(['Clients'], collect($crm['items'])->pluck('label')->all());
    }

    public function test_la_traduction_francaise_couvre_les_libelles_de_l_admin()
    {
        app()->setLocale('fr');
        $this->assertSame('Tableau de bord', __('Dashboard'));
        $this->assertSame('Se déconnecter', __('Logout'));
    }
}
