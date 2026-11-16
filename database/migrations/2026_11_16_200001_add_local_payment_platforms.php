<?php

use Database\Seeders\LocalPaymentPlatformsSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class AddLocalPaymentPlatforms extends Migration
{
    /**
     * Ajoute (sans doublon) FedaPay, KKiaPay et WhatsApp aux moyens de paiement.
     */
    public function up()
    {
        (new LocalPaymentPlatformsSeeder())->run();
    }

    public function down()
    {
        DB::table('payment_platforms')->whereIn('slug', array_keys(LocalPaymentPlatformsSeeder::PLATFORMS))->delete();
    }
}
