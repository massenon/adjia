<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

/**
 * Réglage « cart_enabled » : panier et commande en ligne (0 = désactivés, 1 = activés).
 * Créé désactivé s'il manque ; une valeur déjà enregistrée (donc un choix fait dans l'administration) n'est jamais écrasée.
 */
class CartSettingSeeder extends Seeder
{
    public function run(): void
    {
        Setting::firstOrCreate(['slug' => 'cart_enabled'], ['value' => '0']);
    }
}
