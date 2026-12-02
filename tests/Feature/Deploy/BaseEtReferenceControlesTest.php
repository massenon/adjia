<?php

namespace Tests\Feature\Deploy;

use PHPUnit\Framework\Attributes\DataProvider;

use App\Services\Deploy\Controle;
use App\Services\Deploy\Controles\BaseDeDonneesControles;
use App\Services\Deploy\Controles\ReferenceControles;
use Database\Seeders\ProductionRolloutSeeder;
use Illuminate\Support\Facades\DB;

class BaseEtReferenceControlesTest extends DeployTestCase
{
    private function reference(): array
    {
        return (new ReferenceControles())->controles();
    }

    private function base(): array
    {
        return (new BaseDeDonneesControles())->controles();
    }

    /** Rollout complet, puis menus statiques : ils viennent du thème d'origine, déjà présents dans la base de production. */
    private function etatSain(): void
    {
        (new ProductionRolloutSeeder())->forcerContenu()->__invoke();
        foreach (ReferenceControles::MENUS_STATIQUES as $slug) {
            DB::table('menus')->updateOrInsert(['slug' => $slug], ['en_name' => $slug, 'fr_name' => $slug, 'is_static' => 1, 'status' => 1]);
        }
    }

    public function test_la_base_et_les_migrations_sont_ok()
    {
        $this->assertSame(Controle::OK, $this->niveau($this->base(), 'Base de données joignable'));
        $this->assertSame(Controle::OK, $this->niveau($this->base(), 'Migrations à jour'));
    }

    public function test_une_migration_en_attente_est_bloquante()
    {
        $derniere = DB::table('migrations')->orderByDesc('id')->first();
        DB::table('migrations')->where('id', $derniere->id)->delete();

        $controles = $this->base();
        $this->assertSame(Controle::BLOQUANT, $this->niveau($controles, 'Migrations à jour'));
        $this->assertStringContainsString($derniere->migration, $this->detail($controles, 'Migrations à jour'));
    }

    public function test_apres_le_rollout_toutes_les_donnees_de_reference_sont_ok()
    {
        $this->etatSain();

        foreach ($this->reference() as $controle) {
            $this->assertSame(Controle::OK, $controle->niveau, $controle->libelle . ' : ' . $controle->detail);
        }
    }

    public function test_sur_une_base_vide_les_donnees_de_reference_sont_signalees()
    {
        $controles = $this->reference();

        foreach (['chat', 'crm', 'facturation', 'stock', 'caisse', 'compta'] as $module) {
            $this->assertSame(Controle::BLOQUANT, $this->niveau($controles, 'Permissions du module ' . $module));
        }
        $this->assertSame(Controle::BLOQUANT, $this->niveau($controles, 'Devise par défaut'));
        $this->assertSame(Controle::BLOQUANT, $this->niveau($controles, 'Réglages de contact'));
        $this->assertSame(Controle::BLOQUANT, $this->niveau($controles, '12 catégories'));
        foreach (['Plan comptable', 'Unités de stock', 'Emplacements de stock', 'Points de vente', 'Menus du site'] as $libelle) {
            $this->assertSame(Controle::AVERTISSEMENT, $this->niveau($controles, $libelle), $libelle);
        }
    }

    public static function donneesDefaillantes(): array
    {
        return [
            'permission chat' => ['Permissions du module chat', function () { DB::table('permissions')->where('name', 'chat-list')->delete(); }, Controle::BLOQUANT],
            'permission caisse' => ['Permissions du module caisse', function () { DB::table('permissions')->where('name', 'caisse-vendre')->delete(); }, Controle::BLOQUANT],
            'devise' => ['Devise par défaut', function () { DB::table('settings')->where('slug', 'default_currency')->update(['value' => 'EUR']); }, Controle::BLOQUANT],
            'devise XOF absente' => ['Devise par défaut', function () { DB::table('currencies')->where('currency', 'XOF')->delete(); }, Controle::BLOQUANT],
            'réglage vide' => ['Réglages de contact', function () { DB::table('settings')->where('slug', 'whatsapp')->update(['value' => ' ']); }, Controle::BLOQUANT],
            'plan comptable' => ['Plan comptable', function () { DB::table('compta_comptes')->delete(); }, Controle::AVERTISSEMENT],
            'unité' => ['Unités de stock', function () { DB::table('stock_unites')->where('code', 'kg')->delete(); }, Controle::AVERTISSEMENT],
            'emplacement' => ['Emplacements de stock', function () { DB::table('stock_emplacements')->where('code', 'magasin')->update(['code' => 'autre']); }, Controle::AVERTISSEMENT],
            'point de vente' => ['Points de vente', function () { DB::table('caisse_points_vente')->where('code', 'boutique')->delete(); }, Controle::AVERTISSEMENT],
            'catégorie inactive' => ['12 catégories', function () { DB::table('categories')->where('id', 5)->update(['Status' => 0]); }, Controle::AVERTISSEMENT],
            'menu' => ['Menus du site', function () { DB::table('menus')->where('slug', 'shop')->update(['status' => 0]); }, Controle::AVERTISSEMENT],
        ];
    }

    #[DataProvider('donneesDefaillantes')]
    public function test_chaque_donnee_de_reference_manquante_est_signalee(string $libelle, \Closure $casser, string $niveau)
    {
        $this->etatSain();
        $this->assertSame(Controle::OK, $this->niveau($this->reference(), $libelle));

        $casser();

        $this->assertSame($niveau, $this->niveau($this->reference(), $libelle));
    }
}
