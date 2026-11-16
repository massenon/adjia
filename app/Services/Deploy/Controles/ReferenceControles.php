<?php

namespace App\Services\Deploy\Controles;

use App\Services\Deploy\Controle;
use Database\Seeders\CaissePermissionsSeeder;
use Database\Seeders\ChatPermissionsSeeder;
use Database\Seeders\ComptaPermissionsSeeder;
use Database\Seeders\CrmPermissionsSeeder;
use Database\Seeders\FacturationPermissionsSeeder;
use Database\Seeders\StockDefaultsSeeder;
use Database\Seeders\StockPermissionsSeeder;
use Illuminate\Support\Facades\DB;

/** Données de référence posées par les seeders (voir ProductionRolloutSeeder) : sans elles, des modules entiers sont inutilisables. */
class ReferenceControles extends Verification
{
    /** Les cinq menus statiques du site. */
    public const MENUS_STATIQUES = ['home', 'about-us', 'blog', 'contact', 'shop'];

    /** Réglages de contact indispensables (affichés partout sur le site, dans les e-mails et les PDF). */
    public const REGLAGES = ['call_us', 'whatsapp', 'email', 'address'];

    public const CATEGORIES_ATTENDUES = 12;

    protected function groupe(): string
    {
        return 'Données de référence';
    }

    public function controles(): array
    {
        if (! $this->baseJoignable()) {
            return [$this->bloquer('Données de référence', 'Base injoignable : contrôles impossibles.')];
        }

        return array_merge(
            $this->permissions(),
            $this->reglages(),
            [
                $this->planComptable(),
                $this->codesAbsents('stock_unites', array_keys(StockDefaultsSeeder::UNITES), 'Unités de stock', Controle::AVERTISSEMENT),
                $this->codesAbsents('stock_emplacements', array_keys(StockDefaultsSeeder::EMPLACEMENTS), 'Emplacements de stock', Controle::AVERTISSEMENT),
                $this->codesAbsents('caisse_points_vente', array_keys(CaissePermissionsSeeder::POINTS_VENTE), 'Points de vente de la caisse', Controle::AVERTISSEMENT),
                $this->categories(),
                $this->menus(),
            ]
        );
    }

    /** @return Controle[] */
    private function permissions(): array
    {
        $modules = [
            'chat' => ChatPermissionsSeeder::PERMISSIONS,
            'crm' => CrmPermissionsSeeder::PERMISSIONS,
            'facturation' => FacturationPermissionsSeeder::PERMISSIONS,
            'stock' => StockPermissionsSeeder::PERMISSIONS,
            'caisse' => CaissePermissionsSeeder::PERMISSIONS,
            'compta' => ComptaPermissionsSeeder::PERMISSIONS,
        ];
        $presentes = $this->table('permissions') ? DB::table('permissions')->pluck('name')->all() : [];

        $resultats = [];
        foreach ($modules as $module => $noms) {
            $manquantes = array_values(array_diff($noms, $presentes));
            $resultats[] = $this->selon($manquantes === [], Controle::BLOQUANT, 'Permissions du module ' . $module, count($noms) . ' permissions.', count($manquantes) . ' permission(s) absente(s) : php artisan adjia:deployer-donnees.');
        }

        return $resultats;
    }

    /** @return Controle[] */
    private function reglages(): array
    {
        $valeurs = $this->table('settings') ? DB::table('settings')->whereIn('slug', array_merge(self::REGLAGES, ['default_currency']))->pluck('value', 'slug')->all() : [];

        $absents = array_values(array_filter(self::REGLAGES, function ($cle) use ($valeurs) {
            return trim((string) ($valeurs[$cle] ?? '')) === '';
        }));
        $xof = $this->table('currencies') && DB::table('currencies')->where('currency', 'XOF')->exists();

        return [
            $this->selon(strtoupper((string) ($valeurs['default_currency'] ?? '')) === 'XOF' && $xof, Controle::BLOQUANT, 'Devise par défaut : XOF (FCFA)', '', 'Devise par défaut absente ou différente de XOF : php artisan adjia:deployer-donnees.'),
            $this->selon($absents === [], Controle::BLOQUANT, 'Réglages de contact (téléphone, WhatsApp, e-mail, adresse)', '', 'Réglage(s) vide(s) : ' . implode(', ', $absents) . ' (Administration > Réglages généraux).'),
        ];
    }

    private function planComptable(): Controle
    {
        $nombre = $this->table('compta_comptes') ? DB::table('compta_comptes')->count() : 0;

        return $this->selon($nombre > 0, Controle::AVERTISSEMENT, 'Plan comptable SYSCOHADA importé', $nombre . ' comptes.', 'Aucun compte : php artisan adjia:deployer-donnees.');
    }

    private function codesAbsents(string $table, array $codes, string $libelle, string $niveau): Controle
    {
        $presents = $this->table($table) ? DB::table($table)->pluck('code')->all() : [];
        $manquants = array_values(array_diff($codes, $presents));

        return $this->selon($manquants === [], $niveau, $libelle, implode(', ', $codes), 'Absents : ' . implode(', ', $manquants) . ' : php artisan adjia:deployer-donnees.');
    }

    private function categories(): Controle
    {
        $actives = $this->table('categories') ? DB::table('categories')->where('Status', 1)->count() : 0;
        $niveau = $actives === 0 ? Controle::BLOQUANT : Controle::AVERTISSEMENT;

        return $this->selon($actives >= self::CATEGORIES_ATTENDUES, $niveau, self::CATEGORIES_ATTENDUES . ' catégories actives', $actives . ' catégories actives.', $actives . ' catégorie(s) active(s) sur ' . self::CATEGORIES_ATTENDUES . ' attendues : php artisan adjia:deployer-donnees.');
    }

    private function menus(): Controle
    {
        $presents = $this->table('menus') ? DB::table('menus')->where('status', 1)->pluck('slug')->all() : [];
        $manquants = array_values(array_diff(self::MENUS_STATIQUES, $presents));

        return $this->selon($manquants === [], Controle::AVERTISSEMENT, 'Menus du site', implode(', ', self::MENUS_STATIQUES), 'Menu(s) absent(s) ou inactif(s) : ' . implode(', ', $manquants) . '.');
    }
}
